    </div> <!-- /.content-area -->
</div> <!-- /.main-content -->
</div> <!-- /.app-wrapper -->

<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Global Confirmation Modal -->
<div class="modal-overlay" id="confirmModal">
    <div class="modal" style="max-width: 420px;">
        <div class="modal-body">
            <div class="confirm-modal-content">
                <div class="confirm-icon danger" id="confirmIcon">
                    <i class="fas fa-trash-alt" id="confirmIconInner"></i>
                </div>
                <h3 id="confirmTitle">Konfirmasi Hapus</h3>
                <p id="confirmMessage">Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.</p>
            </div>
        </div>
        <div class="modal-footer" style="justify-content: center;">
            <button class="btn btn-secondary" onclick="closeConfirmModal()">
                <i class="fas fa-times"></i> Batal
            </button>
            <button class="btn btn-danger" id="confirmAction" onclick="executeConfirm()">
                <i class="fas fa-trash-alt"></i> Ya, Hapus
            </button>
        </div>
    </div>
</div>

<script>
// ============================================
// Toast Notification System
// ============================================
function showToast(type, message, duration = 3000) {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = 'toast toast-' + type;
    
    let icon = 'info-circle';
    if (type === 'success') icon = 'check-circle';
    else if (type === 'danger') icon = 'exclamation-circle';
    else if (type === 'warning') icon = 'exclamation-triangle';
    
    toast.innerHTML = '<div class="toast-icon"><i class="fas fa-' + icon + '"></i></div>' +
        '<div class="toast-body">' + message + '</div>' +
        '<button class="toast-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>';
    
    container.appendChild(toast);
    
    // Trigger animation
    requestAnimationFrame(() => {
        toast.classList.add('toast-show');
    });
    
    // Auto-hide after duration
    setTimeout(() => {
        toast.classList.add('toast-hide');
        toast.addEventListener('animationend', () => toast.remove());
    }, duration);
}

// Auto-show flash messages as toast
document.addEventListener('DOMContentLoaded', function() {
    const flashAlerts = document.querySelectorAll('.alert.flash-toast');
    flashAlerts.forEach(alert => {
        const type = alert.dataset.type || 'info';
        const message = alert.dataset.message || alert.textContent.trim();
        showToast(type, message);
        alert.remove();
    });
});

// ============================================
// Search No-Result Validation
// ============================================
function enhancedTableSearch(inputId, tableId, emptyMsgId) {
    document.addEventListener('DOMContentLoaded', function() {
        const input = document.getElementById(inputId);
        if (!input) return;
        
        input.addEventListener('input', function() {
            const filter = this.value.toLowerCase();
            let visibleCount = 0;
            
            // Desktop: filter table rows
            const table = document.getElementById(tableId);
            if (table) {
                const rows = table.querySelectorAll('tbody tr:not(.no-result-row)');
                rows.forEach(row => {
                    const cells = row.getElementsByTagName('td');
                    let found = false;
                    for (let j = 0; j < cells.length; j++) {
                        if (cells[j].textContent.toLowerCase().includes(filter)) {
                            found = true;
                            break;
                        }
                    }
                    row.style.display = found ? '' : 'none';
                    if (found) visibleCount++;
                });
                
                // Show/hide no result row
                let noResultRow = table.querySelector('.no-result-row');
                if (visibleCount === 0 && filter.length > 0) {
                    if (!noResultRow) {
                        noResultRow = document.createElement('tr');
                        noResultRow.className = 'no-result-row';
                        const colSpan = table.querySelector('thead tr').children.length;
                        noResultRow.innerHTML = '<td colspan="' + colSpan + '"><div class="search-empty-state"><i class="fas fa-search"></i><p>Tidak ada hasil untuk "<strong>' + filter + '</strong>"</p></div></td>';
                        table.querySelector('tbody').appendChild(noResultRow);
                    } else {
                        noResultRow.querySelector('strong').textContent = filter;
                        noResultRow.style.display = '';
                    }
                } else if (noResultRow) {
                    noResultRow.style.display = 'none';
                }
            }
            
            // Mobile: filter cards
            const mobileList = document.querySelector('.mobile-card-list');
            if (mobileList) {
                let mobileVisibleCount = 0;
                const cards = mobileList.querySelectorAll('.card, .m-card, .rekam-medis-group');
                cards.forEach(card => {
                    if (card.classList.contains('no-result-card')) return;
                    const text = card.textContent.toLowerCase();
                    const isVisible = text.includes(filter);
                    card.style.display = isVisible ? '' : 'none';
                    if (isVisible) mobileVisibleCount++;
                });
                
                let noResultCard = mobileList.querySelector('.no-result-card');
                if (mobileVisibleCount === 0 && filter.length > 0) {
                    if (!noResultCard) {
                        noResultCard = document.createElement('div');
                        noResultCard.className = 'no-result-card search-empty-state';
                        noResultCard.innerHTML = '<i class="fas fa-search"></i><p>Tidak ada hasil untuk "<strong>' + filter + '</strong>"</p>';
                        mobileList.appendChild(noResultCard);
                    } else {
                        noResultCard.querySelector('strong').textContent = filter;
                        noResultCard.style.display = '';
                    }
                } else if (noResultCard) {
                    noResultCard.style.display = 'none';
                }
            }
        });
    });
}

// Enhanced search for grouped cards (resep, etc.)
function enhancedGroupSearch(inputId) {
    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById(inputId);
        if (!input) return;
        const wrapper = input.closest('.card').querySelector('.card-body-np') || input.closest('.card');
        input.addEventListener('input', function() {
            const filter = this.value.toLowerCase();
            let visibleCount = 0;
            const groups = wrapper.querySelectorAll('.rekam-medis-group:not(.no-result-card)');
            groups.forEach(group => {
                const text = group.textContent.toLowerCase();
                const isVisible = text.includes(filter);
                group.style.display = isVisible ? '' : 'none';
                if (isVisible) visibleCount++;
            });
            
            let noResult = wrapper.querySelector('.no-result-card');
            if (visibleCount === 0 && filter.length > 0) {
                if (!noResult) {
                    noResult = document.createElement('div');
                    noResult.className = 'no-result-card search-empty-state';
                    noResult.style.margin = '16px';
                    noResult.innerHTML = '<i class="fas fa-search"></i><p>Tidak ada hasil untuk "<strong>' + filter + '</strong>"</p>';
                    wrapper.appendChild(noResult);
                } else {
                    noResult.querySelector('strong').textContent = filter;
                    noResult.style.display = '';
                }
            } else if (noResult) {
                noResult.style.display = 'none';
            }
        });
    });
}

// ============================================
// Sidebar Toggle (Mobile)
// ============================================
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    sidebar.classList.toggle('open');
    backdrop.classList.toggle('active');
    document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
}

function closeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar && sidebar.classList.contains('open')) {
        sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Close modal on overlay click
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
        }
    });
});

// ============================================
// Confirmation Modal System
// ============================================
let pendingForm = null;

function showDeleteConfirm(form, itemName) {
    pendingForm = form;
    document.getElementById('confirmIcon').className = 'confirm-icon danger';
    document.getElementById('confirmIconInner').className = 'fas fa-trash-alt';
    document.getElementById('confirmTitle').textContent = 'Konfirmasi Hapus';
    document.getElementById('confirmMessage').textContent = 'Apakah Anda yakin ingin menghapus ' + (itemName || 'data ini') + '? Tindakan ini tidak dapat dibatalkan.';
    document.getElementById('confirmAction').className = 'btn btn-danger';
    document.getElementById('confirmAction').innerHTML = '<i class="fas fa-trash-alt"></i> Ya, Hapus';
    document.getElementById('confirmModal').classList.add('active');
    return false;
}

function showLogoutModal() {
    document.getElementById('logoutModal').classList.add('active');
}

function closeConfirmModal() {
    document.getElementById('confirmModal').classList.remove('active');
    pendingForm = null;
}

function executeConfirm() {
    if (pendingForm) {
        pendingForm.submit();
    }
    closeConfirmModal();
}

// Legacy support
function confirmDelete(message) {
    return false;
}

// Global Accordion Toggle
function toggleAccordion(headerEl) {
    const bodyEl = headerEl.nextElementSibling;
    const iconEl = headerEl.querySelector('.accordion-icon');
    if (!bodyEl) return;
    
    if (bodyEl.style.display === 'none' || bodyEl.style.display === '') {
        bodyEl.style.display = 'block';
        if (iconEl) iconEl.classList.replace('fa-chevron-down', 'fa-chevron-up');
    } else {
        bodyEl.style.display = 'none';
        if (iconEl) iconEl.classList.replace('fa-chevron-up', 'fa-chevron-down');
    }
}

// ============================================
// Toggle Status (Staff/Dokter)
// ============================================
function toggleStatus(type, id, currentStatus) {
    const newStatus = currentStatus === 'aktif' ? 'nonaktif' : 'aktif';
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    form.innerHTML = '<input name="action" value="toggle_status">' +
        '<input name="id" value="' + id + '">' +
        '<input name="status" value="' + newStatus + '">';
    document.body.appendChild(form);
    form.submit();
}

// ============================================
// Custom Date Picker
// ============================================
function initCustomDatePicker(inputEl) {
    if (!inputEl || inputEl.dataset.pickerInit) return;
    inputEl.dataset.pickerInit = 'true';
    inputEl.type = 'hidden';
    
    const wrapper = document.createElement('div');
    wrapper.className = 'custom-datepicker';
    
    const display = document.createElement('div');
    display.className = 'cdp-display';
    
    const selects = document.createElement('div');
    selects.className = 'cdp-selects';
    
    // Day select
    const daySelect = document.createElement('select');
    daySelect.className = 'form-control cdp-select';
    daySelect.innerHTML = '<option value="">Tgl</option>';
    for (let i = 1; i <= 31; i++) {
        daySelect.innerHTML += '<option value="' + String(i).padStart(2,'0') + '">' + i + '</option>';
    }
    
    // Month select
    const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const monthSelect = document.createElement('select');
    monthSelect.className = 'form-control cdp-select cdp-month';
    monthSelect.innerHTML = '<option value="">Bulan</option>';
    months.forEach((m, i) => {
        monthSelect.innerHTML += '<option value="' + String(i+1).padStart(2,'0') + '">' + m + '</option>';
    });
    
    // Year select
    const yearSelect = document.createElement('select');
    yearSelect.className = 'form-control cdp-select';
    const currentYear = new Date().getFullYear();
    yearSelect.innerHTML = '<option value="">Tahun</option>';
    for (let y = currentYear; y >= currentYear - 120; y--) {
        yearSelect.innerHTML += '<option value="' + y + '">' + y + '</option>';
    }
    
    selects.appendChild(daySelect);
    selects.appendChild(monthSelect);
    selects.appendChild(yearSelect);
    wrapper.appendChild(selects);
    
    inputEl.parentNode.insertBefore(wrapper, inputEl.nextSibling);
    
    function updateHidden() {
        const d = daySelect.value, m = monthSelect.value, y = yearSelect.value;
        if (d && m && y) {
            // Validate date
            const date = new Date(y, parseInt(m) - 1, parseInt(d));
            const today = new Date();
            today.setHours(0,0,0,0);
            if (date > today) {
                showToast('danger', 'Tanggal lahir tidak boleh di masa depan');
                inputEl.value = '';
                return;
            }
            if (date.getDate() !== parseInt(d) || date.getMonth() !== parseInt(m) - 1) {
                showToast('danger', 'Tanggal tidak valid');
                inputEl.value = '';
                return;
            }
            inputEl.value = y + '-' + m + '-' + d;
        } else {
            inputEl.value = '';
        }
    }
    
    [daySelect, monthSelect, yearSelect].forEach(s => s.addEventListener('change', updateHidden));
    
    // Pre-fill if value exists
    if (inputEl.value) {
        const parts = inputEl.value.split('-');
        if (parts.length === 3) {
            yearSelect.value = parts[0];
            monthSelect.value = parts[1];
            daySelect.value = parts[2];
        }
    }
}

// Auto-init date pickers
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.custom-date-input').forEach(initCustomDatePicker);

    // ============================================
    // Client-side instant search filter (no reload)
    // ============================================

    function getSearchScope(input) {
        // Laporan pages: input is in #filterForm, data is in #reportArea
        if (input.closest('#filterForm')) {
            return document.getElementById('reportArea');
        }
        // Normal pages: go up to .card-header then parent = the main .card
        var hdr = input.closest('.card-header');
        if (hdr && hdr.parentElement) return hdr.parentElement;
        return input.closest('.card') || document.body;
    }

    function showNoResult(container, visibleCount, filter, isTable) {
        if (isTable) {
            var noRow = container.querySelector('.no-result-row');
            if (visibleCount === 0 && filter) {
                if (!noRow) {
                    noRow = document.createElement('tr');
                    noRow.className = 'no-result-row';
                    var th = container.closest('table').querySelector('thead tr');
                    var cols = th ? th.children.length : 8;
                    noRow.innerHTML = '<td colspan="'+cols+'"><div class="search-empty-state"><i class="fas fa-search"></i><p>Tidak ada hasil untuk "<strong>'+filter+'</strong>"</p></div></td>';
                    container.appendChild(noRow);
                } else { noRow.querySelector('strong').textContent = filter; noRow.style.display = ''; }
            } else if (noRow) { noRow.style.display = 'none'; }
        } else {
            var noEl = container.querySelector('.no-result-card');
            if (visibleCount === 0 && filter) {
                if (!noEl) {
                    noEl = document.createElement('div');
                    noEl.className = 'no-result-card search-empty-state';
                    noEl.style.margin = '16px';
                    noEl.innerHTML = '<i class="fas fa-search"></i><p>Tidak ada hasil untuk "<strong>'+filter+'</strong>"</p>';
                    container.appendChild(noEl);
                } else { noEl.querySelector('strong').textContent = filter; noEl.style.display = ''; }
            } else if (noEl) { noEl.style.display = 'none'; }
        }
    }

    document.querySelectorAll('input[name="q"]').forEach(function(input) {
        input.addEventListener('input', function(e) {
            var filter = this.value.toLowerCase().trim();
            var scope = getSearchScope(this);
            if (!scope) return;

            var processedTables = new Set();
            var processedMobileLists = new Set();

            // 1. Filter grouped cards (Resep accordion groups)
            scope.querySelectorAll('.card-body-np').forEach(function(bp) {
                var groups = bp.querySelectorAll('.rekam-medis-group:not(.no-result-card)');
                if (!groups.length) return;
                var vis = 0;
                
                groups.forEach(function(g) {
                    // Check if the group header (patient name, RM, etc) matches
                    var header = g.querySelector('.card-header');
                    var headerMatch = !filter || (header && header.textContent.toLowerCase().indexOf(filter) !== -1);
                    
                    var table = g.querySelector('table tbody');
                    var rowMatch = false;
                    var visibleRows = 0;
                    
                    if (table) {
                        processedTables.add(table);
                        table.querySelectorAll('tr:not(.no-result-row)').forEach(function(row) {
                            var rMatch = !filter || row.textContent.toLowerCase().indexOf(filter) !== -1;
                            // If the header matched, show all rows. Otherwise, only show matched rows.
                            var showRow = headerMatch || rMatch;
                            row.style.display = showRow ? '' : 'none';
                            if (showRow) visibleRows++;
                            if (rMatch) rowMatch = true;
                        });
                        showNoResult(table, visibleRows, filter, true);
                    }
                    
                    // Also check mobile cards inside groups if any
                    var mobileList = g.querySelector('.mobile-card-list');
                    if (mobileList) {
                        processedMobileLists.add(mobileList);
                        var mVisibleCount = 0;
                        mobileList.querySelectorAll('.m-card:not(.no-result-card)').forEach(function(c) {
                            var cMatch = !filter || c.textContent.toLowerCase().indexOf(filter) !== -1;
                            var showCard = headerMatch || cMatch;
                            c.style.display = showCard ? '' : 'none';
                            if (showCard) mVisibleCount++;
                            if (cMatch) rowMatch = true;
                        });
                        showNoResult(mobileList, mVisibleCount, filter, false);
                    }

                    // Group is visible if header matches OR any content matched
                    var ok = headerMatch || rowMatch;
                    g.style.display = ok ? '' : 'none';
                    if (ok) vis++;
                });
                showNoResult(bp, vis, filter, false);
            });

            // 2. Filter normal table rows (skip those inside groups)
            scope.querySelectorAll('table tbody').forEach(function(tbody) {
                if (processedTables.has(tbody)) return;
                var tableWrap = tbody.closest('.table-responsive');
                if (tableWrap && window.getComputedStyle(tableWrap).display === 'none') return;
                
                var vis = 0;
                tbody.querySelectorAll('tr:not(.no-result-row)').forEach(function(row) {
                    var ok = !filter || row.textContent.toLowerCase().indexOf(filter) !== -1;
                    row.style.display = ok ? '' : 'none';
                    if (ok) vis++;
                });
                showNoResult(tbody, vis, filter, true);
            });

            // 3. Filter normal mobile card lists
            scope.querySelectorAll('.mobile-card-list').forEach(function(ml) {
                if (processedMobileLists.has(ml)) return;
                if (window.getComputedStyle(ml).display === 'none') return;
                
                var vis = 0;
                ml.querySelectorAll('.card, .m-card').forEach(function(c) {
                    if (c.classList.contains('no-result-card') || c.classList.contains('rekam-medis-group')) return;
                    var ok = !filter || c.textContent.toLowerCase().indexOf(filter) !== -1;
                    c.style.display = ok ? '' : 'none';
                    if (ok) vis++;
                });
                showNoResult(ml, vis, filter, false);
            });
        });

        // We DO NOT prevent default on Enter.
        // This allows users to press Enter to submit the form and clear/apply server-side filters (especially useful for Laporan pages)
    });

    // ============================================
    // Auto-submit date inputs on laporan pages
    // ============================================
    var filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.querySelectorAll('input[type="date"]').forEach(function(d) {
            d.addEventListener('change', function() {
                var sel = filterForm.querySelector('select[name="periode"]');
                if (sel) sel.value = 'custom';
                filterForm.submit();
            });
        });
    }
});
</script>
</body>
</html>
