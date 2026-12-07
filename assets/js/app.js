// assets/js/app.js - Xử lý tương tác giao diện cho moni

// Mở / Đóng Modal
function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Đóng Modal khi bấm ra vùng tối bên ngoài
document.addEventListener('click', (e) => {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
        document.body.style.overflow = '';
    }
});

// Xử lý menu 3 chấm (•••)
document.addEventListener('click', (e) => {
    const isDropdownBtn = e.target.closest('.btn-icon-more');
    const allDropdowns = document.querySelectorAll('.dropdown-wrap');

    if (!isDropdownBtn) {
        allDropdowns.forEach(d => d.classList.remove('open'));
        return;
    }

    const currentDropdown = isDropdownBtn.closest('.dropdown-wrap');
    allDropdowns.forEach(d => {
        if (d !== currentDropdown) d.classList.remove('open');
    });

    if (currentDropdown) {
        currentDropdown.classList.toggle('open');
    }
});

// Chuyển đổi loại Chi tiêu / Thu nhập trong Modal Thêm giao dịch
function setTransactionType(type) {
    const expenseBtn = document.getElementById('txTypeExpenseBtn');
    const incomeBtn = document.getElementById('txTypeIncomeBtn');
    const typeInput = document.getElementById('txTypeInput');
    const amountBox = document.getElementById('txAmountBox');
    const submitBtn = document.getElementById('txSubmitBtn');
    const categorySelect = document.getElementById('txCategorySelect');

    if (!typeInput) return;
    typeInput.value = type;

    if (type === 'expense') {
        if (expenseBtn) expenseBtn.classList.add('active');
        if (incomeBtn) incomeBtn.classList.remove('active');
        if (amountBox) {
            amountBox.classList.add('expense-mode');
            amountBox.classList.remove('income-mode');
        }
        if (submitBtn) submitBtn.textContent = 'Lưu khoản chi';
    } else {
        if (incomeBtn) incomeBtn.classList.add('active');
        if (expenseBtn) expenseBtn.classList.remove('active');
        if (amountBox) {
            amountBox.classList.add('income-mode');
            amountBox.classList.remove('expense-mode');
        }
        if (submitBtn) submitBtn.textContent = 'Lưu khoản thu';
    }

    if (categorySelect) {
        Array.from(categorySelect.options).forEach(opt => {
            if (opt.dataset.type) {
                opt.hidden = (opt.dataset.type !== type);
            }
        });
        const firstValid = Array.from(categorySelect.options).find(o => !o.hidden);
        if (firstValid) categorySelect.value = firstValid.value;
    }
}

// Chuyển đổi loại Chi tiêu / Thu nhập trong Modal Chỉnh sửa giao dịch
function setEditTransactionType(type) {
    const expenseBtn = document.getElementById('editTxTypeExpenseBtn');
    const incomeBtn = document.getElementById('editTxTypeIncomeBtn');
    const typeInput = document.getElementById('editTxTypeInput');
    const amountBox = document.getElementById('editTxAmountBox');
    const categorySelect = document.getElementById('editTxCategorySelect');

    if (!typeInput) return;
    typeInput.value = type;

    if (type === 'expense') {
        if (expenseBtn) expenseBtn.classList.add('active');
        if (incomeBtn) incomeBtn.classList.remove('active');
        if (amountBox) {
            amountBox.classList.add('expense-mode');
            amountBox.classList.remove('income-mode');
        }
    } else {
        if (incomeBtn) incomeBtn.classList.add('active');
        if (expenseBtn) expenseBtn.classList.remove('active');
        if (amountBox) {
            amountBox.classList.add('income-mode');
            amountBox.classList.remove('expense-mode');
        }
    }

    if (categorySelect) {
        Array.from(categorySelect.options).forEach(opt => {
            if (opt.dataset.type) {
                opt.hidden = (opt.dataset.type !== type);
            }
        });
        const currentSelected = categorySelect.options[categorySelect.selectedIndex];
        if (!currentSelected || currentSelected.hidden) {
            const firstValid = Array.from(categorySelect.options).find(o => !o.hidden);
            if (firstValid) categorySelect.value = firstValid.value;
        }
    }
}

// Mở Modal Chỉnh sửa giao dịch và đổ dữ liệu có sẵn
function openEditTransactionModal(tx) {
    document.getElementById('editTxId').value = tx.id || '';
    document.getElementById('editTxAmountInput').value = Number(tx.amount || 0).toLocaleString('vi-VN');
    document.getElementById('editTxWalletSelect').value = tx.wallet_id || '';
    document.getElementById('editTxDateInput').value = tx.transaction_date || '';
    document.getElementById('editTxDescInput').value = tx.description || '';

    setEditTransactionType(tx.type || 'expense');
    if (tx.category_id) {
        document.getElementById('editTxCategorySelect').value = tx.category_id;
    }
    openModal('editTransactionModal');
}

// Bật / tắt giao dịch định kỳ
function toggleRecurring(id, isChecked) {
    const form = document.createElement('form');
    form.method = 'POST';
    const base = window.APP_BASE || '';
    form.action = base + '/api/recurring_actions.php';

    const actInput = document.createElement('input');
    actInput.type = 'hidden';
    actInput.name = 'action';
    actInput.value = 'toggle';
    form.appendChild(actInput);

    const idInput = document.createElement('input');
    idInput.type = 'hidden';
    idInput.name = 'id';
    idInput.value = id;
    form.appendChild(idInput);

    const statusInput = document.createElement('input');
    statusInput.type = 'hidden';
    statusInput.name = 'is_active';
    statusInput.value = isChecked ? 1 : 0;
    form.appendChild(statusInput);

    document.body.appendChild(form);
    form.submit();
}

// Tự động format dấu chấm phân tách hàng nghìn khi nhập số tiền
function setupAmountInputFormatter(inputId) {
    const el = document.getElementById(inputId);
    if (!el) return;

    el.addEventListener('input', function() {
        const val = this.value.replace(/\D/g, '');
        if (val) {
            this.value = parseInt(val, 10).toLocaleString('vi-VN');
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    setupAmountInputFormatter('txAmountInput');
    setupAmountInputFormatter('editTxAmountInput');
    setupAmountInputFormatter('transferAmountInput');
    setupAmountInputFormatter('budgetLimitInput');
});
