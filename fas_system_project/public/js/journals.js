/**
 * FAS System - Journals Module
 * 
 * هذه الوحدة تتعامل مع القيود المحاسبية
 */

class JournalManager {
    constructor() {
        this.currentJournal = null;
        this.journalLines = [];
        this.accounts = [];
        this.aiSuggestions = [];
        
        this.initialize();
    }

    /**
     * Initialize journal manager
     */
    initialize() {
        this.setupEventListeners();
        this.loadAccounts();
    }

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        // Journal form
        const journalForm = document.getElementById('journalForm');
        if (journalForm) {
            journalForm.addEventListener('submit', this.handleJournalSubmit.bind(this));
        }

        // Add journal line button
        const addLineBtn = document.getElementById('addJournalLine');
        if (addLineBtn) {
            addLineBtn.addEventListener('click', this.addJournalLine.bind(this));
        }

        // Save draft button
        const saveDraftBtn = document.getElementById('saveDraft');
        if (saveDraftBtn) {
            saveDraftBtn.addEventListener('click', this.saveDraft.bind(this));
        }

        // Description input for AI suggestions
        const descriptionInput = document.getElementById('description');
        if (descriptionInput) {
            descriptionInput.addEventListener('input', debounce(() => {
                this.getAISuggestions();
            }, 1000));
        }
    }

    /**
     * Load chart of accounts
     */
    async loadAccounts() {
        try {
            // Mock accounts data - in real app this would come from API
            this.accounts = [
                { id: 1, code: '1001', name: 'النقدية في الصندوق', type: 'asset' },
                { id: 2, code: '1002', name: 'النقدية في البنوك', type: 'asset' },
                { id: 3, code: '1201', name: 'الذمم المدينة', type: 'asset' },
                { id: 4, code: '2001', name: 'الذمم الدائنة', type: 'liability' },
                { id: 5, code: '3001', name: 'رأس المال', type: 'equity' },
                { id: 6, code: '4001', name: 'الإيرادات', type: 'revenue' },
                { id: 7, code: '5001', name: 'المصروفات', type: 'expense' },
                { id: 8, code: '5002', name: 'مصروفات إدارية', type: 'expense' },
                { id: 9, code: '5003', name: 'مصروفات بيعية', type: 'expense' },
                { id: 10, code: '1202', name: 'مخزون', type: 'asset' }
            ];
        } catch (error) {
            console.error('Accounts load error:', error);
        }
    }

    /**
     * Load journal create page
     */
    async loadJournalCreate() {
        try {
            this.resetForm();
            
            // Set default date to today
            const today = new Date().toISOString().split('T')[0];
            const dateInput = document.getElementById('journalDate');
            if (dateInput) {
                dateInput.value = today;
            }

            // Add initial journal line
            if (this.journalLines.length === 0) {
                this.addJournalLine();
            }

        } catch (error) {
            console.error('Journal create load error:', error);
            showToast('حدث خطأ في تحميل صفحة القيد', 'error');
        }
    }

    /**
     * Add journal line
     */
    addJournalLine() {
        const lineId = generateId();
        const lineNumber = this.journalLines.length + 1;
        
        const line = {
            id: lineId,
            line_number: lineNumber,
            account_id: '',
            description: '',
            debit_amount: 0,
            credit_amount: 0
        };
        
        this.journalLines.push(line);
        this.renderJournalLines();
    }

    /**
     * Remove journal line
     */
    removeJournalLine(lineId) {
        this.journalLines = this.journalLines.filter(line => line.id !== lineId);
        this.renderJournalLines();
        this.calculateTotals();
    }

    /**
     * Render journal lines
     */
    renderJournalLines() {
        const container = document.getElementById('journalLines');
        if (!container) return;

        const html = this.journalLines.map(line => `
            <tr data-line-id="${line.id}">
                <td class="px-6 py-4 whitespace-nowrap">
                    <select class="account-select form-control" data-line="${line.id}" data-field="account_id">
                        <option value="">اختر الحساب</option>
                        ${this.accounts.map(account => `
                            <option value="${account.id}" ${line.account_id == account.id ? 'selected' : ''}>
                                ${account.code} - ${account.name}
                            </option>
                        `).join('')}
                    </select>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <input type="text" class="form-control" data-line="${line.id}" data-field="description" 
                           value="${line.description}" placeholder="وصف البند">
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <input type="number" class="form-control debit-input" data-line="${line.id}" data-field="debit_amount" 
                           value="${line.debit_amount}" placeholder="0.00" step="0.01" min="0">
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <input type="number" class="form-control credit-input" data-line="${line.id}" data-field="credit_amount" 
                           value="${line.credit_amount}" placeholder="0.00" step="0.01" min="0">
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <button type="button" class="btn btn-danger btn-sm remove-line" data-line="${line.id}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');

        container.innerHTML = html;

        // Add event listeners
        this.addLineEventListeners();
    }

    /**
     * Add event listeners to journal line inputs
     */
    addLineEventListeners() {
        // Account select
        document.querySelectorAll('.account-select').forEach(select => {
            select.addEventListener('change', (e) => {
                const lineId = e.target.dataset.line;
                const field = e.target.dataset.field;
                const value = e.target.value;
                
                this.updateJournalLine(lineId, field, value);
                this.getAISuggestions();
            });
        });

        // Description inputs
        document.querySelectorAll('input[data-field="description"]').forEach(input => {
            input.addEventListener('input', (e) => {
                const lineId = e.target.dataset.line;
                const field = e.target.dataset.field;
                const value = e.target.value;
                
                this.updateJournalLine(lineId, field, value);
            });
        });

        // Amount inputs
        document.querySelectorAll('.debit-input, .credit-input').forEach(input => {
            input.addEventListener('input', (e) => {
                const lineId = e.target.dataset.line;
                const field = e.target.dataset.field;
                const value = parseFloat(e.target.value) || 0;
                
                this.updateJournalLine(lineId, field, value);
                this.calculateTotals();
                
                // Clear the other side if this side has value
                if (field === 'debit_amount' && value > 0) {
                    const creditInput = document.querySelector(`input[data-line="${lineId}"][data-field="credit_amount"]`);
                    if (creditInput) {
                        creditInput.value = '';
                        this.updateJournalLine(lineId, 'credit_amount', 0);
                    }
                } else if (field === 'credit_amount' && value > 0) {
                    const debitInput = document.querySelector(`input[data-line="${lineId}"][data-field="debit_amount"]`);
                    if (debitInput) {
                        debitInput.value = '';
                        this.updateJournalLine(lineId, 'debit_amount', 0);
                    }
                }
            });
        });

        // Remove line buttons
        document.querySelectorAll('.remove-line').forEach(button => {
            button.addEventListener('click', (e) => {
                const lineId = e.target.dataset.line;
                this.removeJournalLine(lineId);
            });
        });
    }

    /**
     * Update journal line
     */
    updateJournalLine(lineId, field, value) {
        const line = this.journalLines.find(l => l.id === lineId);
        if (line) {
            line[field] = value;
        }
    }

    /**
     * Calculate totals
     */
    calculateTotals() {
        const totalDebit = this.journalLines.reduce((sum, line) => sum + (parseFloat(line.debit_amount) || 0), 0);
        const totalCredit = this.journalLines.reduce((sum, line) => sum + (parseFloat(line.credit_amount) || 0), 0);

        // Update total fields
        const totalDebitField = document.getElementById('totalDebit');
        const totalCreditField = document.getElementById('totalCredit');

        if (totalDebitField) {
            totalDebitField.value = formatCurrency(totalDebit);
        }

        if (totalCreditField) {
            totalCreditField.value = formatCurrency(totalCredit);
        }

        // Check if journal is balanced
        const isBalanced = Math.abs(totalDebit - totalCredit) < 0.01;
        
        // Update field colors
        if (totalDebitField) {
            totalDebitField.className = isBalanced ? 
                'w-full px-3 py-2 bg-green-100 border border-green-300 rounded-lg text-green-900 font-bold' :
                'w-full px-3 py-2 bg-red-100 border border-red-300 rounded-lg text-red-900 font-bold';
        }

        if (totalCreditField) {
            totalCreditField.className = isBalanced ? 
                'w-full px-3 py-2 bg-green-100 border border-green-300 rounded-lg text-green-900 font-bold' :
                'w-full px-3 py-2 bg-red-100 border border-red-300 rounded-lg text-red-900 font-bold';
        }

        return isBalanced;
    }

    /**
     * Get AI suggestions
     */
    async getAISuggestions() {
        const description = document.getElementById('description')?.value;
        
        if (!description || description.length < 10) {
            return;
        }

        try {
            const response = await AIAPI.suggestAccounts(description);
            
            if (response.success && response.data) {
                this.aiSuggestions = response.data;
                this.renderAISuggestions();
            }
            
        } catch (error) {
            console.error('AI suggestions error:', error);
        }
    }

    /**
     * Render AI suggestions
     */
    renderAISuggestions() {
        const container = document.getElementById('aiSuggestions');
        const listContainer = document.getElementById('suggestionsList');
        
        if (!container || !listContainer) return;

        if (this.aiSuggestions.length === 0) {
            container.classList.add('hidden');
            return;
        }

        const html = this.aiSuggestions.map(suggestion => `
            <div class="ai-suggestion">
                <div class="flex items-center justify-between mb-2">
                    <span class="font-medium">${suggestion.account_name}</span>
                    <span class="confidence text-xs">ثقة: ${suggestion.confidence}%</span>
                </div>
                <p class="text-sm text-gray-600 mb-2">${suggestion.reason}</p>
                <div class="actions">
                    <button class="btn btn-sm btn-success apply-suggestion" data-suggestion='${JSON.stringify(suggestion)}'>
                        <i class="fas fa-check mr-1"></i>تطبيق
                    </button>
                    <button class="btn btn-sm btn-secondary dismiss-suggestion">
                        <i class="fas fa-times mr-1"></i>تجاهل
                    </button>
                </div>
            </div>
        `).join('');

        listContainer.innerHTML = html;
        container.classList.remove('hidden');

        // Add event listeners
        container.querySelectorAll('.apply-suggestion').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const suggestion = JSON.parse(e.target.dataset.suggestion);
                this.applyAISuggestion(suggestion);
            });
        });

        container.querySelectorAll('.dismiss-suggestion').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const suggestionEl = e.target.closest('.ai-suggestion');
                suggestionEl.remove();
                
                if (listContainer.children.length === 0) {
                    container.classList.add('hidden');
                }
            });
        });
    }

    /**
     * Apply AI suggestion
     */
    applyAISuggestion(suggestion) {
        // Find empty line or add new one
        let targetLine = this.journalLines.find(line => !line.account_id);
        
        if (!targetLine) {
            this.addJournalLine();
            targetLine = this.journalLines[this.journalLines.length - 1];
        }

        // Apply suggestion
        targetLine.account_id = suggestion.account_id;
        targetLine.description = suggestion.description || targetLine.description;
        
        // Re-render lines
        this.renderJournalLines();
        this.calculateTotals();

        // Remove suggestion
        const suggestionEl = document.querySelector(`[data-suggestion='${JSON.stringify(suggestion)}']`);
        if (suggestionEl) {
            suggestionEl.closest('.ai-suggestion').remove();
        }
    }

    /**
     * Handle journal form submission
     */
    async handleJournalSubmit(event) {
        event.preventDefault();

        // Validate form
        if (!this.validateForm()) {
            return;
        }

        // Check if journal is balanced
        if (!this.calculateTotals()) {
            showToast('القيد غير متوازن. يجب أن يكون إجمالي المدين يساوي إجمالي الدائن', 'error');
            return;
        }

        try {
            this.showSubmitLoading(true);

            // Prepare data
            const formData = new FormData(event.target);
            const journalData = {
                journal_date: formData.get('journal_date'),
                reference_number: formData.get('reference_number'),
                description: formData.get('description'),
                lines: this.journalLines.filter(line => line.account_id)
            };

            // Submit to API
            const response = await JournalAPI.create(journalData);

            if (response.success) {
                showToast('تم حفظ القيد بنجاح', 'success');
                this.resetForm();
                
                // Redirect to journal list
                setTimeout(() => {
                    navigateToPage('journal-list');
                }, 1500);
            } else {
                showToast(response.message || 'فشل في حفظ القيد', 'error');
            }

        } catch (error) {
            console.error('Journal submit error:', error);
            showToast('حدث خطأ في حفظ القيد', 'error');
        } finally {
            this.showSubmitLoading(false);
        }
    }

    /**
     * Validate form
     */
    validateForm() {
        const required = ['journalDate', 'description'];
        let isValid = true;

        required.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field && !field.value.trim()) {
                field.classList.add('border-red-500');
                isValid = false;
            } else if (field) {
                field.classList.remove('border-red-500');
            }
        });

        // Validate journal lines
        const validLines = this.journalLines.filter(line => 
            line.account_id && (line.debit_amount > 0 || line.credit_amount > 0)
        );

        if (validLines.length === 0) {
            showToast('يجب إضافة بند واحد على الأقل', 'error');
            isValid = false;
        }

        return isValid;
    }

    /**
     * Save as draft
     */
    async saveDraft() {
        try {
            // Prepare draft data
            const draftData = {
                status: 'draft',
                journal_date: document.getElementById('journalDate')?.value,
                reference_number: document.getElementById('referenceNumber')?.value,
                description: document.getElementById('description')?.value,
                lines: this.journalLines
            };

            // Save draft (mock implementation)
            localStorage.setItem('journal_draft', JSON.stringify(draftData));
            
            showToast('تم حفظ المسودة', 'success');
            
        } catch (error) {
            console.error('Save draft error:', error);
            showToast('حدث خطأ في حفظ المسودة', 'error');
        }
    }

    /**
     * Load draft
     */
    loadDraft() {
        try {
            const draftData = localStorage.getItem('journal_draft');
            if (draftData) {
                const draft = JSON.parse(draftData);
                
                // Populate form
                document.getElementById('journalDate').value = draft.journal_date || '';
                document.getElementById('referenceNumber').value = draft.reference_number || '';
                document.getElementById('description').value = draft.description || '';
                
                // Populate lines
                this.journalLines = draft.lines || [];
                this.renderJournalLines();
                this.calculateTotals();
                
                showToast('تم تحميل المسودة', 'success');
            }
            
        } catch (error) {
            console.error('Load draft error:', error);
            showToast('حدث خطأ في تحميل المسودة', 'error');
        }
    }

    /**
     * Reset form
     */
    resetForm() {
        // Reset form fields
        const form = document.getElementById('journalForm');
        if (form) {
            form.reset();
        }

        // Reset journal lines
        this.journalLines = [];
        this.renderJournalLines();

        // Reset totals
        const totalDebitField = document.getElementById('totalDebit');
        const totalCreditField = document.getElementById('totalCredit');
        
        if (totalDebitField) totalDebitField.value = formatCurrency(0);
        if (totalCreditField) totalCreditField.value = formatCurrency(0);

        // Hide AI suggestions
        const aiSuggestions = document.getElementById('aiSuggestions');
        if (aiSuggestions) {
            aiSuggestions.classList.add('hidden');
        }

        // Clear AI suggestions
        this.aiSuggestions = [];
    }

    /**
     * Show/hide submit loading
     */
    showSubmitLoading(show) {
        const submitBtn = document.querySelector('#journalForm button[type="submit"]');
        const saveDraftBtn = document.getElementById('saveDraft');
        
        if (submitBtn) {
            submitBtn.disabled = show;
            submitBtn.innerHTML = show ? 
                '<div class="spinner mr-2"></div>جاري الحفظ...' : 
                'حفظ القيد';
        }
        
        if (saveDraftBtn) {
            saveDraftBtn.disabled = show;
        }
    }
}

// Create global journal manager instance
const JournalManager = new JournalManager();

/**
 * Load journal create page
 */
async function loadJournalCreate() {
    await JournalManager.loadJournalCreate();
}

/**
 * Load journal list page
 */
async function loadJournalList() {
    // Implementation for journal list
    console.log('Loading journal list...');
}

// Export for use in other modules
window.JournalManager = JournalManager;