@extends('layouts.admin')

@section('content')
<style>
.td-overdue { color: #ef4444; }
.td-normal { color: #374151; }
.badge-unpaid { background-color: #fee2e2; color: #b91c1c; }
.badge-partial { background-color: #fef3c7; color: #b45309; }
.badge-default { background-color: #f3f4f6; color: #374151; }
</style>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
    <h1 style="margin:0;font-size:22px;line-height:28px;font-weight:600;color:#111827;">Process Payment - {{ $consumer->name }}</h1>
    <a href="{{ route('admin.payments.select_consumer') }}" style="color:#6b7280;text-decoration:none;">← Back to Consumer Selection</a>
</div>

<!-- Consumer Info -->
<div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
    <h3 style="margin:0 0 12px 0;font-size:16px;font-weight:600;color:#111827;">Consumer Information</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
        <div>
            <strong style="color:#374151;">Account Number:</strong>
            <span style="color:#6b7280;">{{ $consumer->account_number ?? '—' }}</span>
        </div>
        <div>
            <strong style="color:#374151;">Tag Number:</strong>
            <span style="color:#6b7280;">{{ $consumer->current_tag_number ?? '—' }}</span>
        </div>
        <div>
            <strong style="color:#374151;">Address:</strong>
            <span style="color:#6b7280;">{{ $consumer->address ?? '—' }}</span>
        </div>
        <div>
            <strong style="color:#374151;">Current Arrears:</strong>
            <span style="color:#ef4444;font-weight:600;">₱{{ number_format($currentArrears, 2) }}</span>
        </div>
    </div>
</div>

<!-- Billing History -->
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
    <h3 style="margin:0 0 16px 0;font-size:16px;font-weight:600;color:#111827;">Billing History</h3>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:600px;">
            <thead style="background:#f9fafb;">
                <tr>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">
                        <input type="checkbox" id="selectAll" style="margin-right:8px;">
                        Select
                    </th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Billing Month</th>
                    <th style="padding:12px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Bill Amount</th>
                    <th style="padding:12px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Arrears</th>
                    <th style="padding:12px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Total Due</th>
                    <th style="padding:12px;text-align:right;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Amount After Due Date</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Status</th>
                    <th style="padding:12px;text-align:left;border-bottom:1px solid #e5e7eb;font-size:12px;font-weight:600;color:#374151;">Due Date</th>
                </tr>
            </thead>
            <tbody id="billsTable">
                @foreach($unpaidBills as $bill)
                    @php
                        $billTotal = (float) ($bill->display_total ?? ($bill->total_due ?? $bill->amount ?? 0));
                        $billArrears = isset($bill->derived_arrears) ? (float) $bill->derived_arrears : (isset($bill->arrears) ? (float) $bill->arrears : 0.0);
                        $totalDue = $billTotal; // total due before penalty
                        $isOverdue = now()->isAfter($bill->due_date);
                        $penaltyRate = $isOverdue ? (float) data_get($billing, "penalties.{$consumer->type}", data_get($billing, 'penalties.residential', 0)) : 0;
                        $penalty = $billTotal * $penaltyRate;
                        $amountAfterDue = $totalDue + $penalty;
                        $dueColor = $isOverdue ? '#ef4444' : '#374151';
                    @endphp
                    <tr data-bill-id="{{ $bill->id }}" data-due="{{ $bill->due_date->toDateString() }}" data-total="{{ number_format($billTotal, 2, '.', '') }}" data-arrears="{{ number_format($billArrears, 2, '.', '') }}" style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:12px;">
                            <input type="checkbox" class="bill-checkbox" name="selected_bills[]" value="{{ $bill->id }}" style="margin:0;">
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">
                            {{ $bill->billing_month->format('F Y') }}
                        </td>
                        <td style="padding:12px;text-align:right;font-size:14px;color:#374151;">
                            ₱{{ number_format(max($billTotal - $billArrears, 0), 2) }}
                        </td>
                        <td style="padding:12px;text-align:right;font-size:14px;color:#ef4444;">
                            ₱{{ number_format($billArrears, 2) }}
                        </td>
                        <td style="padding:12px;text-align:right;font-size:14px;color:#374151;">
                            ₱{{ number_format($totalDue, 2) }}
                        </td>
                        <td class="{{ $isOverdue ? 'td-overdue' : 'td-normal' }}" style="padding:12px;text-align:right;font-size:14px;">
                            ₱{{ number_format($amountAfterDue, 2) }}
                            @if($isOverdue)
                                <br><small style="color:#ef4444;">(includes ₱{{ number_format($penalty, 2) }} penalty)</small>
                            @endif
                        </td>
                        <td style="padding:12px;">
                            @php
                                $statusClass = match($bill->status) {
                                    'unpaid' => 'badge-unpaid',
                                    'partial' => 'badge-partial',
                                    default => 'badge-default'
                                };
                            @endphp
                            <span class="{{ $statusClass }}" style="font-size:12px;padding:2px 8px;border-radius:999px;">
                                {{ ucfirst($bill->status) }}
                            </span>
                        </td>
                        <td style="padding:12px;font-size:14px;color:#374151;">
                            {{ $bill->due_date->format('M d, Y') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="margin-top:8px;padding:8px;background:#f3f4f6;border-radius:4px;">
        <p style="margin:0;font-size:14px;color:#4b5563;">
            <i class="fas fa-info-circle" style="color:#3b82f6;margin-right:4px;"></i>
            Selecting bills will mark them as "Selected for Payment". The actual payment will only be processed after you complete the payment details below and click "Process Payment".
        </p>
    </div>
</div>

<!-- Payment Options -->
<div style="background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-bottom:16px;">
    <h3 style="margin:0 0 16px 0;font-size:16px;font-weight:600;color:#111827;">Payment Options</h3>

    <form id="paymentForm" method="POST" action="{{ route('admin.payments.store') }}">
        @csrf
        <input type="hidden" name="consumer_id" value="{{ $consumer->id }}">

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:16px;margin-bottom:16px;">
            <!-- Payment Type -->
            <div>
                <label style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:8px;">Payment Type</label>
                <div style="display:flex;gap:12px;">
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="radio" name="payment_type" value="full" checked style="margin:0;">
                        <span>Full Payment</span>
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="radio" name="payment_type" value="partial" style="margin:0;">
                        <span>Partial Payment</span>
                    </label>
                </div>
            </div>

            <!-- Payment Date -->
            <div>
                <label for="payment_date" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:8px;">Payment Date</label>
                <input type="date" name="payment_date" id="payment_date" value="{{ date('Y-m-d') }}" required style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
            </div>

            <!-- Payment Method -->
            <div>
                <label for="payment_method" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:8px;">Payment Method</label>
                <select name="payment_method" id="payment_method" required style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;">
                    <option value="">Select Payment Method</option>
                    <option value="cash" selected>Cash</option>
                    <option value="check">Check</option>
                    <option value="gcash">GCash</option>
                    <option value="paymaya">PayMaya</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <!-- Payment Amount (shown only for partial payments) -->
            <div id="partialAmountDiv" style="display:none;">
                <label for="payment_amount" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:8px;">Payment Amount</label>
                <input type="number" name="payment_amount" id="payment_amount" step="0.01" min="0.01" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:4px;" placeholder="Enter amount">
            </div>
        </div>

        <!-- Summary Panel -->
        <div id="summaryPanel" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px;margin-top:16px;opacity:0.5;">
            <h4 style="margin:0 0 12px 0;font-size:14px;font-weight:600;color:#111827;">Payment Summary</h4>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
                <div>
                    <strong style="color:#374151;">Selected Months:</strong>
                    <span id="selectedMonths" style="color:#6b7280;">None</span>
                </div>
                <div>
                    <strong style="color:#374151;">Total Amount Selected:</strong>
                    <span id="totalSelected" style="color:#374151;">₱0.00</span>
                </div>
                <div>
                    <strong style="color:#374151;">Arrears Carried Over:</strong>
                    <span id="arrearsCarried" style="color:#ef4444;">₱0.00</span>
                </div>
                <div>
                    <strong style="color:#374151;">Penalty:</strong>
                    <span id="penaltyAmount" style="color:#ef4444;">₱0.00</span>
                </div>
                <div>
                    <strong style="color:#374151;">Final Payment Amount:</strong>
                    <span id="finalAmount" style="color:#059669;font-weight:600;font-size:18px;">₱0.00</span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div style="display:flex;gap:12px;margin-top:16px;">
            <button type="submit" id="processPaymentBtn" style="background:#10b981;color:#fff;border:none;padding:12px 24px;border-radius:4px;cursor:pointer;font-weight:600;" disabled>
                Process Payment
            </button>
            <a href="{{ route('admin.payments.select_consumer') }}" style="background:#6b7280;color:#fff;text-decoration:none;padding:12px 24px;border-radius:4px;">Cancel</a>
        </div>
    </form>
</div>

<!-- Success Modal -->
<div id="successModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;">
    <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);background:#fff;padding:24px;border-radius:8px;width:90%;max-width:400px;text-align:center;">
        <div style="margin-bottom:16px;color:#059669;">
            <i class="fas fa-check-circle" style="font-size:48px;"></i>
        </div>
        <h3 style="margin:0 0 8px 0;font-size:18px;font-weight:600;color:#111827;">Payment Successful!</h3>
        <p style="margin:0 0 20px 0;color:#6b7280;">The payment has been processed successfully.</p>
        <div style="display:flex;justify-content:center;gap:12px;">
            <a href="{{ route('admin.payments.select_consumer') }}" style="background:#10b981;color:#fff;border:none;padding:12px 24px;border-radius:4px;cursor:pointer;font-weight:600;text-decoration:none;">Process Another Payment</a>
            <button onclick="closeSuccessModal()" style="background:#6b7280;color:#fff;border:none;padding:12px 24px;border-radius:4px;cursor:pointer;font-weight:600;">Close</button>
        </div>
    </div>
</div>

<!-- JavaScript for real-time calculations -->
<script>
const updateStatuses = false;
function showSuccessModal() {
    document.getElementById('successModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeSuccessModal() {
    document.getElementById('successModal').style.display = 'none';
    document.body.style.overflow = 'auto';
}

document.addEventListener('DOMContentLoaded', function() {
    // Store original status for each bill
    document.querySelectorAll('tr[data-bill-id]').forEach(row => {
        const statusCell = row.cells[6].querySelector('span');
        row.dataset.originalStatus = statusCell.textContent;
        row.dataset.originalBg = statusCell.style.backgroundColor || '';
        row.dataset.originalColor = statusCell.style.color || '';
    });

    // Check for payment success message
    const paymentSuccess = sessionStorage.getItem('paymentSuccess');
    const paymentMessage = sessionStorage.getItem('paymentMessage');
    if (paymentSuccess === 'true') {
        sessionStorage.removeItem('paymentSuccess');
        sessionStorage.removeItem('paymentMessage');
        
        // Show success message if redirected from payment
        const messageDiv = document.createElement('div');
        messageDiv.style.cssText = 'position:fixed;top:1rem;right:1rem;padding:1rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:0.375rem;color:#15803d;max-width:24rem;z-index:50;';
        messageDiv.textContent = paymentMessage;
        document.body.appendChild(messageDiv);
        setTimeout(() => messageDiv.remove(), 5000);
    }

    const selectAllCheckbox = document.getElementById('selectAll');
    const billCheckboxes = document.querySelectorAll('.bill-checkbox');
    
    // Store original status for each bill
    billCheckboxes.forEach(checkbox => {
        const row = checkbox.closest('tr');
        const statusCell = row.cells[6].querySelector('span');
        checkbox.setAttribute('data-original-status', statusCell.textContent.toLowerCase());
    });
    
    const paymentTypeRadios = document.querySelectorAll('input[name="payment_type"]');
    const partialAmountDiv = document.getElementById('partialAmountDiv');
    const paymentAmountInput = document.getElementById('payment_amount');
    const paymentDateInput = document.getElementById('payment_date');
    const summaryPanel = document.getElementById('summaryPanel');
    const processPaymentBtn = document.getElementById('processPaymentBtn');
    // Initialize payment amount disabled state for Full Payment by default
    try {
        const initType = document.querySelector('input[name="payment_type"]:checked');
        if (!initType || initType.value !== 'partial') {
            paymentAmountInput.disabled = true;
            paymentAmountInput.required = false;
        }
    } catch(e) {}

    // Payment type toggle
    paymentTypeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'partial') {
                partialAmountDiv.style.display = 'block';
                paymentAmountInput.required = true;
                paymentAmountInput.disabled = false;
                const finalAmountText = document.getElementById('finalAmount').textContent;
                const maxAmount = parseFloat(finalAmountText.replace(/[₱,]/g, ''));
                paymentAmountInput.max = maxAmount;
            } else {
                partialAmountDiv.style.display = 'none';
                paymentAmountInput.required = false;
                paymentAmountInput.disabled = true;
                paymentAmountInput.value = '';
            }
            updateSummary();
        });
    });

    // Select all functionality
    selectAllCheckbox.addEventListener('change', function() {
        billCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateSummary();
    });

    // Individual bill selection
    billCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const row = this.closest('tr');
            if (!this.checked && row) {
                const statusCell = row.cells[6].querySelector('span');
                const currentStatus = statusCell.textContent.toLowerCase();
                if (currentStatus === 'will be paid' || currentStatus === 'will be partial') {
                    const originalStatus = row.querySelector('.bill-checkbox').getAttribute('data-original-status') || 'unpaid';
                    statusCell.style.backgroundColor = originalStatus === 'partial' ? '#fef3c7' : '#fee2e2';
                    statusCell.style.color = originalStatus === 'partial' ? '#b45309' : '#b91c1c';
                    statusCell.textContent = originalStatus.charAt(0).toUpperCase() + originalStatus.slice(1);
                }
            }
            updateSelectAllState();
            updateSummary();
        });
    });

    // Payment date change
    paymentDateInput.addEventListener('change', updateSummary);

    // Payment amount change (for partial payments)
    paymentAmountInput.addEventListener('input', updateSummary);

    function updateSelectAllState() {
        const checkedBoxes = document.querySelectorAll('.bill-checkbox:checked');
        selectAllCheckbox.checked = checkedBoxes.length === billCheckboxes.length && billCheckboxes.length > 0;
    }

    function updateSummary() {
        // Calculate totals without updating statuses
        const selectedBills = [];
        const selectedCheckboxes = document.querySelectorAll('.bill-checkbox:checked');

        selectedCheckboxes.forEach(checkbox => {
        const row = checkbox.closest('tr');
        const billData = {
        id: checkbox.value,
        month: row.cells[1].textContent.trim(),
        amount: parseFloat(row.cells[2].textContent.replace(/[₱,]/g, '')),
        arrears: parseFloat(row.cells[3].textContent.replace(/[₱,]/g, '')),
        totalDue: parseFloat(row.cells[4].textContent.replace(/[₱,]/g, '')),
        amountAfterDue: parseFloat(row.cells[5].textContent.replace(/[₱,]/g, '')),
        dueDateIso: (row.dataset.due || '').trim()
        };
        selectedBills.push(billData);
        });

        if (selectedBills.length === 0) {
            summaryPanel.style.opacity = '0.5';
            processPaymentBtn.disabled = true;
            document.getElementById('selectedMonths').textContent = 'None';
            document.getElementById('totalSelected').textContent = '₱0.00';
            document.getElementById('arrearsCarried').textContent = '₱0.00';
            document.getElementById('penaltyAmount').textContent = '₱0.00';
            document.getElementById('finalAmount').textContent = '₱0.00';
            return;
        }

        summaryPanel.style.opacity = '1';
        processPaymentBtn.disabled = false;

        // Update selected months
        const months = selectedBills.map(bill => bill.month).join(', ');
        document.getElementById('selectedMonths').textContent = months;

        // Calculate totals
        const totalSelected = selectedBills.reduce((sum, bill) => sum + bill.totalDue, 0);
        const totalArrears = selectedBills.reduce((sum, bill) => sum + bill.arrears, 0);
        const paymentDate = new Date(paymentDateInput.value);
        const currentArrears = parseFloat('{{ $currentArrears }}');

        // Calculate penalty
        let totalPenalty = 0;
        const penaltyRate = parseFloat('{{ data_get($billing, "penalties.{$consumer->type}", data_get($billing, "penalties.residential", 0)) }}');
        selectedBills.forEach(bill => {
            const dueDate = new Date((bill.dueDateIso || '') + 'T00:00:00');
            if (paymentDate > dueDate) {
                const billPenalty = bill.totalDue * penaltyRate;
                totalPenalty += billPenalty;
            }
        });

        // Update display
        document.getElementById('totalSelected').textContent = '₱' + totalSelected.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('arrearsCarried').textContent = '₱' + totalArrears.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('penaltyAmount').textContent = '₱' + totalPenalty.toLocaleString('en-US', {minimumFractionDigits: 2});

        // Calculate final amount
        const paymentType = document.querySelector('input[name="payment_type"]:checked').value;
        let finalAmount = totalSelected + totalPenalty;
        let selectedTotal = finalAmount;

        if (paymentType === 'partial') {
            const partialAmount = parseFloat(paymentAmountInput.value) || 0;
            finalAmount = Math.min(partialAmount, selectedTotal);
        } else if (updateStatuses) {
            // Only update statuses if explicitly requested
            document.querySelectorAll('.bill-checkbox:checked').forEach(checkbox => {
                const row = checkbox.closest('tr');
                if (row) {
                    const statusCell = row.cells[6].querySelector('span');
                    if (!row.dataset.originalStatus) {
                        row.dataset.originalStatus = statusCell.textContent;
                    }
                    statusCell.style.backgroundColor = '#f0fdf4';
                    statusCell.style.color = '#15803d';
                    statusCell.textContent = 'Will be Paid';
                }
            });
        }

        document.getElementById('finalAmount').textContent = '₱' + finalAmount.toLocaleString('en-US', {minimumFractionDigits: 2});
    }

    // Initial summary update
    updateSummary();

    // Payment validation
    function validatePayment() {
        const selectedBills = document.querySelectorAll('.bill-checkbox:checked');
        if (selectedBills.length === 0) {
            alert('Please select at least one bill to pay.');
            return false;
        }

        const paymentMethod = document.getElementById('payment_method').value;
        if (!paymentMethod) {
            alert('Please select a payment method.');
            return false;
        }

        const paymentType = document.querySelector('input[name="payment_type"]:checked').value;
        if (paymentType === 'partial') {
            const partialAmount = parseFloat(document.getElementById('payment_amount').value);
            const finalAmount = parseFloat(document.getElementById('finalAmount').textContent.replace(/[₱,]/g, ''));
            if (!partialAmount || partialAmount <= 0) {
                alert('Please enter a valid payment amount.');
                return false;
            }
            if (partialAmount > finalAmount) {
                alert('Partial payment amount cannot exceed the total amount due.');
                return false;
            }
        }

        return true;
    }

    // Form submission handling
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!validatePayment()) {
            return;
        }

        const submitBtn = document.getElementById('processPaymentBtn');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Processing...';

        const formData = new FormData(this);
        // For full payments, exclude payment_amount to avoid numeric validation on empty string
        try {
            const selPaymentType = document.querySelector('input[name="payment_type"]:checked')?.value || 'full';
            if (selPaymentType !== 'partial') {
                formData.delete('payment_amount');
            }
        } catch(e) {}
        // Ensure selected bills are included (checkboxes are outside the form)
        document.querySelectorAll('.bill-checkbox:checked').forEach(cb => {
            formData.append('selected_bills[]', cb.value);
        });
        
        // Add payment summary data
        const finalAmountValue = parseFloat(document.getElementById('finalAmount').textContent.replace(/[₱,]/g, ''));
        const penaltyValue = parseFloat(document.getElementById('penaltyAmount').textContent.replace(/[₱,]/g, ''));
        const arrearsValue = parseFloat(document.getElementById('arrearsCarried').textContent.replace(/[₱,]/g, ''));
        
        formData.append('total_amount', finalAmountValue);
        formData.append('total_penalty', penaltyValue);
        formData.append('total_arrears', arrearsValue);
        
        // Add distribution data for partial payments (compute penalty consistently with selected payment date)
        if (document.querySelector('input[name="payment_type"]:checked').value === 'partial') {
            const payDate = new Date(document.getElementById('payment_date').value);
            const penRate = parseFloat('{{ data_get($billing, "penalties.{$consumer->type}", data_get($billing, "penalties.residential", 0)) }}') || 0;
            const selectedBillsData = Array.from(document.querySelectorAll('.bill-checkbox:checked')).map(checkbox => {
                const row = checkbox.closest('tr');
                const totalDue = parseFloat((row.dataset.total || '0')) || parseFloat(row.cells[4].textContent.replace(/[₱,]/g, '')) || 0;
                const dueIso = (row.dataset.due || '').trim();
                const overdue = dueIso ? (payDate > new Date(dueIso + 'T00:00:00')) : false;
                const penalty = overdue ? (totalDue * penRate) : 0;
                return { id: checkbox.value, totalDue, penalty };
            });
            formData.append('bills_distribution', JSON.stringify(selectedBillsData));
        }

        fetch(this.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(async response => {
            const data = await response.json().catch(() => null);
            if (!response.ok) {
                let msg = 'Payment processing failed.';
                if (data) {
                    if (data.message) { msg = data.message; }
                    if (data.errors) {
                        try {
                            const errs = Object.values(data.errors).flat().join(' ');
                            if (errs) msg = errs;
                        } catch (e) {}
                    }
                }
                throw new Error(msg);
            }
            return data;
        })
        .then(data => {
            if (data.success) {
                showSuccessModal();
                // Refresh all relevant pages showing bill status
                const reloadPages = () => {
                    // Store success message in session storage
                    sessionStorage.setItem('paymentSuccess', 'true');
                    sessionStorage.setItem('paymentMessage', data.message || 'Payment processed successfully');
                    
                    // Redirect to records page to show updated statuses
                    window.location.href = '{{ route("records.bills") }}';
                };
                
                // Remove any existing event listeners
                const modal = document.getElementById('successModal');
                const closeBtn = modal.querySelector('button');
                const newPaymentBtn = modal.querySelector('a');
                
                // Remove old listeners if they exist
                const oldCloseListener = closeBtn.getAttribute('data-listener');
                const oldNewPaymentListener = newPaymentBtn.getAttribute('data-listener');
                if (oldCloseListener) closeBtn.removeEventListener('click', window[oldCloseListener]);
                if (oldNewPaymentListener) newPaymentBtn.removeEventListener('click', window[oldNewPaymentListener]);
                
                // Add new event listeners
                closeBtn.addEventListener('click', reloadPages);
                newPaymentBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    reloadPages();
                });
                
                // Store references to listeners
                closeBtn.setAttribute('data-listener', 'reloadPages');
                window.reloadPages = reloadPages; // Keep reference to prevent garbage collection
            } else {
                alert(data.message || 'An error occurred while processing the payment.');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while processing the payment. Please try again.');
            
            // Reset the form state
            submitBtn.disabled = false;
            submitBtn.textContent = 'Process Payment';
            
            // Revert any temporary status changes
            document.querySelectorAll('.bill-checkbox:checked').forEach(checkbox => {
                const row = checkbox.closest('tr');
                if (row) {
                    const statusCell = row.cells[6].querySelector('span');
                    statusCell.style.backgroundColor = row.dataset.originalBg || '';
                    statusCell.style.color = row.dataset.originalColor || '';
                    statusCell.textContent = row.dataset.originalStatus || 'Unpaid';
                }
            });
        })
        .finally(() => {
            if (document.getElementById('successModal').style.display !== 'block') {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Process Payment';
            }
        });
    });
});
</script>
@endsection
