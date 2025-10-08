<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ExcelService;
use App\Services\MessageService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    private ExcelService $excelService;
    private UserService $userService;
    private MessageService $messageService;

    public function __construct(
        ExcelService $excelService,
        UserService $userService,
        MessageService $messageService
    ) {
        $this->excelService = $excelService;
        $this->userService = $userService;
        $this->messageService = $messageService;
    }

    /**
     * Upload Excel file
     */
    public function uploadExcel(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls|max:10240', // 10MB max
            'user_id' => 'required|exists:users,id'
        ]);

        $user = User::find($request->user_id);
        
        if (!$user->isSuperAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $file = $request->file('excel_file');
            $fileName = 'excel_' . time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('excel', $fileName, 'local');

            // Validate Excel file
            $validationErrors = $this->excelService->validateExcelFile(storage_path('app/' . $filePath));
            
            if (!empty($validationErrors)) {
                Storage::delete($filePath);
                return response()->json([
                    'error' => 'Excel validation failed',
                    'details' => $validationErrors
                ], 400);
            }

            // Process Excel file
            $results = $this->excelService->processExcelFile(storage_path('app/' . $filePath), $user);

            // Clean up file
            Storage::delete($filePath);

            Log::info('Excel upload completed', [
                'uploaded_by' => $user->id,
                'results' => $results
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Excel file processed successfully',
                'results' => $results
            ]);

        } catch (\Exception $e) {
            Log::error('Excel upload failed', [
                'uploaded_by' => $user->id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'error' => 'Failed to process Excel file',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user by ID for role change
     */
    public function getUserById(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'admin_id' => 'required|exists:users,id'
        ]);

        $admin = User::find($request->admin_id);
        $targetUser = User::find($request->user_id);

        if (!$admin->isSuperAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $targetUser->id,
                'full_name' => $targetUser->full_name,
                'phone_number' => $targetUser->phone_number,
                'role' => $targetUser->role,
                'event_access_granted' => $targetUser->event_access_granted
            ]
        ]);
    }

    /**
     * Change user role
     */
    public function changeUserRole(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'new_role' => 'required|in:user,admin,super_admin',
            'admin_id' => 'required|exists:users,id'
        ]);

        $admin = User::find($request->admin_id);
        $targetUser = User::find($request->user_id);

        if (!$admin->isSuperAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $oldRole = $targetUser->role;
        $this->userService->changeRole($targetUser, $request->new_role);

        Log::info('User role changed via API', [
            'admin_id' => $admin->id,
            'target_user_id' => $targetUser->id,
            'old_role' => $oldRole,
            'new_role' => $request->new_role
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User role changed successfully',
            'user' => [
                'id' => $targetUser->id,
                'full_name' => $targetUser->full_name,
                'old_role' => $oldRole,
                'new_role' => $targetUser->role
            ]
        ]);
    }

    /**
     * Get system statistics
     */
    public function getSystemStats(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        $user = User::find($request->user_id);

        if (!$user->isSuperAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $stats = $this->userService->getSystemStats();

        return response()->json([
            'success' => true,
            'stats' => $stats
        ]);
    }

    /**
     * Get admin users list
     */
    public function getAdminUsers(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        $user = User::find($request->user_id);

        if (!$user->isSuperAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $admins = $this->userService->getAdminUsers();

        return response()->json([
            'success' => true,
            'admins' => $admins->map(function ($admin) {
                return [
                    'id' => $admin->id,
                    'full_name' => $admin->full_name,
                    'phone_number' => $admin->phone_number,
                    'role' => $admin->role,
                    'created_at' => $admin->created_at
                ];
            })
        ]);
    }

    /**
     * Verify user attendance
     */
    public function verifyAttendance(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'admin_id' => 'required|exists:users,id'
        ]);

        $admin = User::find($request->admin_id);
        $targetUser = User::find($request->user_id);

        if (!$admin->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if (!$targetUser->event_access_granted) {
            return response()->json(['error' => 'User does not have event access'], 400);
        }

        if ($targetUser->attended_at) {
            return response()->json([
                'error' => 'User already attended',
                'attended_at' => $targetUser->attended_at,
                'verified_by' => $targetUser->attendVerifiedBy->full_name ?? 'Unknown'
            ], 400);
        }

        $this->userService->markAsAttended($targetUser, $admin);

        Log::info('User attendance verified via API', [
            'admin_id' => $admin->id,
            'target_user_id' => $targetUser->id
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User attendance verified successfully',
            'user' => [
                'id' => $targetUser->id,
                'full_name' => $targetUser->full_name,
                'attended_at' => $targetUser->attended_at
            ]
        ]);
    }

    /**
     * Get user by phone or national code
     */
    public function getUserByPhoneOrNational(Request $request)
    {
        $request->validate([
            'input' => 'required|string',
            'admin_id' => 'required|exists:users,id'
        ]);

        $admin = User::find($request->admin_id);

        if (!$admin->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $input = trim($request->input);
        $user = null;

        // Check if it's a phone number
        if ($this->userService->validatePhoneNumber($input)) {
            $phoneNumber = $this->userService->normalizePhoneNumber($input);
            $user = $this->userService->findByPhoneNumber($phoneNumber);
        }
        // Check if it's a national code
        elseif ($this->userService->validateNationalCode($input)) {
            $user = $this->userService->findByNationalCode($input);
        }
        else {
            return response()->json(['error' => 'Invalid format'], 400);
        }

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'phone_number' => $user->phone_number,
                'national_code' => $user->national_code,
                'city' => $user->city,
                'role' => $user->role,
                'event_access_granted' => $user->event_access_granted,
                'attended_at' => $user->attended_at,
                'attend_verified_by' => $user->attendVerifiedBy->full_name ?? null
            ]
        ]);
    }
}
