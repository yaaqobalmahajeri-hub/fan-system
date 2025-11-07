<?php
/**
 * FAS System - Journal Controller
 * 
 * هذا المتحكم يتعامل مع القيود المحاسبية
 */

namespace App\Controllers;

use App\Core\Request;
use App\Services\JournalService;
use App\Services\LoggerService;
use App\Services\BlockchainService;

class JournalController
{
    private $journalService;
    private $logger;
    private $blockchainService;
    
    public function __construct()
    {
        $this->journalService = new JournalService();
        $this->logger = new LoggerService();
        $this->blockchainService = new BlockchainService();
    }
    
    /**
     * Get all journals with pagination and filtering
     */
    public function index(Request $request)
    {
        try {
            $params = $request->allQuery();
            
            // Set default pagination
            $page = max(1, intval($params['page'] ?? 1));
            $limit = max(10, min(100, intval($params['limit'] ?? 20)));
            
            // Build filters
            $filters = [
                'status' => $params['status'] ?? null,
                'date_from' => $params['date_from'] ?? null,
                'date_to' => $params['date_to'] ?? null,
                'created_by' => $params['created_by'] ?? null,
                'period_month' => $params['period_month'] ?? null,
                'period_year' => $params['period_year'] ?? null
            ];
            
            // Remove null values
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });
            
            $result = $this->journalService->getJournals($page, $limit, $filters);
            
            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $result['total'],
                    'total_pages' => $result['total_pages']
                ]
            ]);
            
        } catch (\Exception $e) {
            $this->logger->error('Get journals error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في الحصول على القيود'
            ], 500);
        }
    }
    
    /**
     * Get single journal by ID
     */
    public function show(Request $request)
    {
        try {
            $id = intval($request->param('id'));
            
            if (!$id) {
                return response()->json([
                    'success' => false,
                    'message' => 'معرف القيد غير صحيح'
                ], 400);
            }
            
            $journal = $this->journalService->getJournalById($id);
            
            if (!$journal) {
                return response()->json([
                    'success' => false,
                    'message' => 'القيد غير موجود'
                ], 404);
            }
            
            // Check permissions
            $user = $request->user();
            if (!$this->canViewJournal($user, $journal)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح بعرض هذا القيد'
                ], 403);
            }
            
            return response()->json([
                'success' => true,
                'data' => $journal
            ]);
            
        } catch (\Exception $e) {
            $this->logger->error('Get journal error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في الحصول على القيد'
            ], 500);
        }
    }
    
    /**
     * Create new journal
     */
    public function store(Request $request)
    {
        try {
            $data = $request->body();
            $user = $request->user();
            
            // Validate input
            $errors = $this->validateJournalData($data);
            if (!empty($errors)) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات القيد غير صحيحة',
                    'errors' => $errors
                ], 422);
            }
            
            // Check permissions
            if (!$this->canCreateJournal($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح بإنشاء قيود'
                ], 403);
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Create journal
            $journalId = $this->journalService->createJournal($data, $user['id']);
            
            // Create blockchain hash for audit trail
            $this->blockchainService->createHash('journal', $journalId, $data);
            
            // Commit transaction
            $this->db->commit();
            
            // Log activity
            $this->logger->info('Journal created', [
                'journal_id' => $journalId,
                'user_id' => $user['id'],
                'description' => $data['description']
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'تم إنشاء القيد بنجاح',
                'data' => ['id' => $journalId]
            ], 201);
            
        } catch (\Exception $e) {
            // Rollback transaction
            if (isset($this->db)) {
                $this->db->rollback();
            }
            
            $this->logger->error('Create journal error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في إنشاء القيد'
            ], 500);
        }
    }
    
    /**
     * Update existing journal
     */
    public function update(Request $request)
    {
        try {
            $id = intval($request->param('id'));
            $data = $request->body();
            $user = $request->user();
            
            if (!$id) {
                return response()->json([
                    'success' => false,
                    'message' => 'معرف القيد غير صحيح'
                ], 400);
            }
            
            // Get existing journal
            $journal = $this->journalService->getJournalById($id);
            if (!$journal) {
                return response()->json([
                    'success' false,
                    'message' => 'القيد غير موجود'
                ], 404);
            }
            
            // Check permissions
            if (!$this->canUpdateJournal($user, $journal)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح بتعديل هذا القيد'
                ], 403);
            }
            
            // Validate input
            $errors = $this->validateJournalData($data, true);
            if (!empty($errors)) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات القيد غير صحيحة',
                    'errors' => $errors
                ], 422);
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Update journal
            $success = $this->journalService->updateJournal($id, $data, $user['id']);
            
            if ($success) {
                // Create blockchain hash for audit trail
                $this->blockchainService->createHash('journal', $id, $data);
                
                // Commit transaction
                $this->db->commit();
                
                // Log activity
                $this->logger->info('Journal updated', [
                    'journal_id' => $id,
                    'user_id' => $user['id']
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'تم تحديث القيد بنجاح'
                ]);
            } else {
                // Rollback transaction
                $this->db->rollback();
                
                return response()->json([
                    'success' => false,
                    'message' => 'فشل تحديث القيد'
                ], 400);
            }
            
        } catch (\Exception $e) {
            // Rollback transaction
            if (isset($this->db)) {
                $this->db->rollback();
            }
            
            $this->logger->error('Update journal error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في تحديث القيد'
            ], 500);
        }
    }
    
    /**
     * Delete journal
     */
    public function destroy(Request $request)
    {
        try {
            $id = intval($request->param('id'));
            $user = $request->user();
            
            if (!$id) {
                return response()->json([
                    'success' => false,
                    'message' => 'معرف القيد غير صحيح'
                ], 400);
            }
            
            // Get journal
            $journal = $this->journalService->getJournalById($id);
            if (!$journal) {
                return response()->json([
                    'success' => false,
                    'message' => 'القيد غير موجود'
                ], 404);
            }
            
            // Check permissions
            if (!$this->canDeleteJournal($user, $journal)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح بحذف هذا القيد'
                ], 403);
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Delete journal (soft delete)
            $success = $this->journalService->deleteJournal($id, $user['id']);
            
            if ($success) {
                // Commit transaction
                $this->db->commit();
                
                // Log activity
                $this->logger->info('Journal deleted', [
                    'journal_id' => $id,
                    'user_id' => $user['id']
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'تم حذف القيد بنجاح'
                ]);
            } else {
                // Rollback transaction
                $this->db->rollback();
                
                return response()->json([
                    'success' => false,
                    'message' => 'فشل حذف القيد'
                ], 400);
            }
            
        } catch (\Exception $e) {
            // Rollback transaction
            if (isset($this->db)) {
                $this->db->rollback();
            }
            
            $this->logger->error('Delete journal error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في حذف القيد'
            ], 500);
        }
    }
    
    /**
     * Approve journal
     */
    public function approve(Request $request)
    {
        try {
            $id = intval($request->param('id'));
            $user = $request->user();
            $data = $request->body();
            
            if (!$id) {
                return response()->json([
                    'success' => false,
                    'message' => 'معرف القيد غير صحيح'
                ], 400);
            }
            
            // Get journal
            $journal = $this->journalService->getJournalById($id);
            if (!$journal) {
                return response()->json([
                    'success' => false,
                    'message' => 'القيد غير موجود'
                ], 404);
            }
            
            // Check permissions
            if (!$this->canApproveJournal($user, $journal)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح باعتماد هذا القيد'
                ], 403);
            }
            
            // Verify 2FA if required
            if ($this->requires2FA($user) && empty($data['otp'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'رمز التحقق مطلوب',
                    'requires_2fa' => true
                ], 422);
            }
            
            if (!empty($data['otp'])) {
                $verifyResult = $this->verify2FA($data['otp'], $user);
                if (!$verifyResult['success']) {
                    return response()->json([
                        'success' => false,
                        'message' => $verifyResult['message']
                    ], 422);
                }
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Approve journal
            $success = $this->journalService->approveJournal($id, $user['id']);
            
            if ($success) {
                // Create blockchain hash for audit trail
                $this->blockchainService->createHash('journal_approval', $id, [
                    'approved_by' => $user['id'],
                    'approved_at' => date('Y-m-d H:i:s')
                ]);
                
                // Commit transaction
                $this->db->commit();
                
                // Log activity
                $this->logger->info('Journal approved', [
                    'journal_id' => $id,
                    'user_id' => $user['id']
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'تم اعتماد القيد بنجاح'
                ]);
            } else {
                // Rollback transaction
                $this->db->rollback();
                
                return response()->json([
                    'success' => false,
                    'message' => 'فشل اعتماد القيد'
                ], 400);
            }
            
        } catch (\Exception $e) {
            // Rollback transaction
            if (isset($this->db)) {
                $this->db->rollback();
            }
            
            $this->logger->error('Approve journal error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في اعتماد القيد'
            ], 500);
        }
    }
    
    /**
     * Reject journal
     */
    public function reject(Request $request)
    {
        try {
            $id = intval($request->param('id'));
            $user = $request->user();
            $data = $request->body();
            
            if (!$id) {
                return response()->json([
                    'success' => false,
                    'message' => 'معرف القيد غير صحيح'
                ], 400);
            }
            
            // Get journal
            $journal = $this->journalService->getJournalById($id);
            if (!$journal) {
                return response()->json([
                    'success' => false,
                    'message' => 'القيد غير موجود'
                ], 404);
            }
            
            // Check permissions
            if (!$this->canRejectJournal($user, $journal)) {
                return response()->json([
                    'success' => false,
                    'message' => 'غير مصرح برفض هذا القيد'
                ], 403);
            }
            
            // Validate rejection reason
            if (empty($data['reason'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'سبب الرفض مطلوب'
                ], 422);
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Reject journal
            $success = $this->journalService->rejectJournal($id, $user['id'], $data['reason']);
            
            if ($success) {
                // Commit transaction
                $this->db->commit();
                
                // Log activity
                $this->logger->info('Journal rejected', [
                    'journal_id' => $id,
                    'user_id' => $user['id'],
                    'reason' => $data['reason']
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'تم رفض القيد بنجاح'
                ]);
            } else {
                // Rollback transaction
                $this->db->rollback();
                
                return response()->json([
                    'success' => false,
                    'message' => 'فشل رفض القيد'
                ], 400);
            }
            
        } catch (\Exception $e) {
            // Rollback transaction
            if (isset($this->db)) {
                $this->db->rollback();
            }
            
            $this->logger->error('Reject journal error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في رفض القيد'
            ], 500);
        }
    }
    
    /**
     * Validate journal data
     */
    private function validateJournalData(array $data, bool $isUpdate = false): array
    {
        $errors = [];
        
        if (!$isUpdate || isset($data['journal_date'])) {
            if (empty($data['journal_date'])) {
                $errors['journal_date'] = 'تاريخ القيد مطلوب';
            }
        }
        
        if (!$isUpdate || isset($data['description'])) {
            if (empty($data['description'])) {
                $errors['description'] = 'وصف القيد مطلوب';
            }
        }
        
        if (!$isUpdate || isset($data['lines'])) {
            if (empty($data['lines']) || !is_array($data['lines'])) {
                $errors['lines'] = 'بنود القيد مطلوبة';
            } else {
                foreach ($data['lines'] as $index => $line) {
                    if (empty($line['account_id'])) {
                        $errors["lines.$index.account_id"] = "حساب البند " . ($index + 1) . " مطلوب";
                    }
                    if (empty($line['debit_amount']) && empty($line['credit_amount'])) {
                        $errors["lines.$index.amount"] = "مبلغ المدين أو الدائن للبند " . ($index + 1) . " مطلوب";
                    }
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Check if user can view journal
     */
    private function canViewJournal(array $user, array $journal): bool
    {
        // Admin can view all journals
        if (in_array('admin', $user['roles'] ?? [])) {
            return true;
        }
        
        // User can view their own journals
        if ($journal['created_by'] == $user['id']) {
            return true;
        }
        
        // Senior accountant can view all journals
        if (in_array('senior_accountant', $user['roles'] ?? [])) {
            return true;
        }
        
        // Internal auditor can view all journals
        if (in_array('internal_auditor', $user['roles'] ?? [])) {
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if user can create journal
     */
    private function canCreateJournal(array $user): bool
    {
        $allowedRoles = ['admin', 'accountant', 'senior_accountant'];
        return count(array_intersect($allowedRoles, $user['roles'] ?? [])) > 0;
    }
    
    /**
     * Check if user can update journal
     */
    private function canUpdateJournal(array $user, array $journal): bool
    {
        // Admin can update all journals
        if (in_array('admin', $user['roles'] ?? [])) {
            return true;
        }
        
        // User can update their own draft journals
        if ($journal['created_by'] == $user['id'] && $journal['status'] == 'draft') {
            return true;
        }
        
        // Senior accountant can update pending journals
        if (in_array('senior_accountant', $user['roles'] ?? []) && $journal['status'] == 'pending') {
            return true;
        }
        
        return false;
    }
    
    /**
     * Check if user can delete journal
     */
    private function canDeleteJournal(array $user, array $journal): bool
    {
        // Only admin can delete journals
        return in_array('admin', $user['roles'] ?? []);
    }
    
    /**
     * Check if user can approve journal
     */
    private function canApproveJournal(array $user, array $journal): bool
    {
        $allowedRoles = ['admin', 'senior_accountant', 'financial_manager'];
        return in_array('admin', $user['roles'] ?? []) || 
               (in_array('senior_accountant', $user['roles'] ?? []) && $journal['status'] == 'pending');
    }
    
    /**
     * Check if user can reject journal
     */
    private function canRejectJournal(array $user, array $journal): bool
    {
        return $this->canApproveJournal($user, $journal);
    }
    
    /**
     * Check if user requires 2FA
     */
    private function requires2FA(array $user): bool
    {
        // In real implementation, check user preferences and settings
        return false;
    }
    
    /**
     * Verify 2FA code
     */
    private function verify2FA(string $code, array $user): array
    {
        // In real implementation, verify against:
        // - SMS code
        // - Authenticator app
        // - Email code
        
        // Mock verification for now
        $validCodes = ['123456', '654321', '000000'];
        
        if (in_array($code, $validCodes)) {
            return ['success' => true];
        }
        
        return [
            'success' => false,
            'message' => 'رمز التحقق غير صحيح'
        ];
    }
}