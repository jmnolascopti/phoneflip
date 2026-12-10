document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-auth-target]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.dataset.authTarget;
            document.getElementById('loginForm')?.classList.toggle('d-none', targetId !== 'loginForm');
            document.querySelectorAll('.auth-panel').forEach((panel) => {
                panel.classList.toggle('d-none', panel.id !== targetId);
            });
        });
    });

    const requestedAuthPanel = new URLSearchParams(window.location.search).get('auth');
    if (requestedAuthPanel === 'register' || requestedAuthPanel === 'forgot') {
        document.querySelector(`[data-auth-target="${requestedAuthPanel}Panel"]`)?.click();
    }

    document.querySelectorAll('form[data-password-confirm]').forEach((form) => {
        const passwordInput = form.querySelector('[name="password"], [name="new_password"]');
        const confirmInput = form.querySelector('[name="confirm_password"]');
        if (!passwordInput || !confirmInput) return;
        const validateMatch = () => {
            confirmInput.setCustomValidity(confirmInput.value && confirmInput.value !== passwordInput.value
                ? 'Passwords do not match.'
                : '');
        };
        passwordInput.addEventListener('input', validateMatch);
        confirmInput.addEventListener('input', validateMatch);
    });

    const initializeSearchableSelect = (select) => {
        if (!window.Choices || select.dataset.searchable === 'true') return;
        select.dataset.searchable = 'true';
        const wasRequired = select.required;
        const choices = new window.Choices(select, {
            allowHTML: false,
            itemSelectText: '',
            searchEnabled: true,
            searchPlaceholderValue: 'Type to search...',
            searchResultLimit: 1000,
            shouldSort: false
        });
        select._choicesInstance = choices;
        if (wasRequired) {
            select.dataset.choiceRequired = 'true';
            select.required = false;
            select.addEventListener('change', () => {
                const wrapper = select.closest('.choices');
                wrapper?.classList.remove('is-invalid');
                wrapper?.querySelector('.choices-validation-message')?.remove();
            });
        }
    };

    document.querySelectorAll('select').forEach(initializeSearchableSelect);
    if (window.Choices && document.body) {
        new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (!(node instanceof Element)) return;
                    if (node.matches('select')) initializeSearchableSelect(node);
                    node.querySelectorAll('select').forEach(initializeSearchableSelect);
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const missingSelect = Array.from(form.querySelectorAll('select[data-choice-required="true"]'))
            .find((select) => !select.disabled && !select.value);
        if (!missingSelect) return;

        event.preventDefault();
        const wrapper = missingSelect.closest('.choices');
        wrapper?.classList.add('is-invalid');
        if (wrapper && !wrapper.querySelector('.choices-validation-message')) {
            const message = document.createElement('div');
            message.className = 'choices-validation-message small text-danger mt-1';
            message.textContent = 'Please choose an option.';
            wrapper.appendChild(message);
        }
        missingSelect._choicesInstance?.showDropdown();
        wrapper?.querySelector('.choices__input--cloned')?.focus();
    }, true);

    const focusTarget = new URLSearchParams(window.location.search).get('focus');
    if (focusTarget) {
        requestAnimationFrame(() => {
            const target = document.getElementById(focusTarget);
            const searchInput = target?.closest('.choices')?.querySelector('.choices__input--cloned');
            (searchInput || target)?.focus();
        });
    }

    document.querySelectorAll('.modal').forEach((modalEl) => {
        if (modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
    });

    if (window.lucide) {
        window.lucide.createIcons();
    }

    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggleBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');

    const openSidebar = () => {
        if (sidebar) sidebar.classList.add('open');
        if (backdrop) backdrop.classList.add('show');
        document.body.style.overflow = 'hidden';
    };

    const closeSidebar = () => {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
        document.body.style.overflow = '';
    };

    if (toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    /* ============================================
       MOBILE SIDEBAR ENHANCEMENTS
       ============================================ */

    // Close sidebar on navigation link click (mobile)
    if (sidebar) {
        sidebar.querySelectorAll('.nav-item-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    closeSidebar();
                }
            });
        });
    }

    // Swipe to close sidebar
    let touchStartX = 0;
    let touchStartY = 0;
    let isSwiping = false;

    if (sidebar) {
        sidebar.addEventListener('touchstart', (e) => {
            if (!sidebar.classList.contains('open')) return;
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
            isSwiping = true;
        }, { passive: true });

        sidebar.addEventListener('touchmove', (e) => {
            if (!isSwiping || !sidebar.classList.contains('open')) return;
            const touchX = e.touches[0].clientX;
            const touchY = e.touches[0].clientY;
            const deltaX = touchX - touchStartX;
            const deltaY = touchY - touchStartY;
            
            // Only handle horizontal swipe (right to left)
            if (Math.abs(deltaX) > Math.abs(deltaY) && deltaX < -30) {
                e.preventDefault();
                sidebar.style.transform = `translateX(${Math.max(deltaX, -300)}px)`;
            }
        }, { passive: false });

        sidebar.addEventListener('touchend', (e) => {
            if (!isSwiping) return;
            isSwiping = false;
            const deltaX = e.changedTouches[0].clientX - touchStartX;
            
            sidebar.style.transition = 'transform 220ms var(--ease-apple)';
            
            if (deltaX < -80) {
                closeSidebar();
            } else {
                sidebar.style.transform = '';
            }
            
            // Reset transition after animation
            setTimeout(() => {
                sidebar.style.transition = '';
            }, 220);
        });
    }

    // Swipe from left edge to open sidebar
    let edgeTouchStartX = 0;
    document.addEventListener('touchstart', (e) => {
        if (window.innerWidth >= 992) return;
        if (sidebar?.classList.contains('open')) return;
        edgeTouchStartX = e.touches[0].clientX;
    }, { passive: true });

    document.addEventListener('touchmove', (e) => {
        if (window.innerWidth >= 992) return;
        if (sidebar?.classList.contains('open')) return;
        const touchX = e.touches[0].clientX;
        const deltaX = touchX - edgeTouchStartX;
        
        // Only trigger from left edge (within 20px)
        if (edgeTouchStartX < 20 && deltaX > 50) {
            openSidebar();
        }
    }, { passive: true });

    // Handle resize - close sidebar if desktop
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992 && sidebar?.classList.contains('open')) {
            closeSidebar();
        }
    });

    // Keyboard: Escape to close sidebar
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar?.classList.contains('open')) {
            closeSidebar();
        }
    });

    const chartDataEl = document.getElementById('dashboardChartData');
    if (chartDataEl && window.Chart) {
        try {
            const payload = JSON.parse(chartDataEl.textContent);
            const profitCanvas = document.getElementById('dashboardProfitChart');
            const statusCanvas = document.getElementById('dashboardStatusChart');

            if (profitCanvas) {
                new Chart(profitCanvas, {
                    type: 'bar',
                    data: {
                        labels: payload.months || [],
                        datasets: [{
                            label: 'Net Profit (' + (payload.currency || '₱') + ')',
                            data: payload.profits || [],
                            backgroundColor: '#0071e3',
                            borderRadius: 8,
                            maxBarThickness: 36
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: '#f0f0f5' }
                            },
                            x: {
                                grid: { display: false }
                            }
                        }
                    }
                });
            }

            if (statusCanvas) {
                new Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: payload.statusLabels || [],
                        datasets: [{
                            data: payload.statusValues || [],
                            backgroundColor: ['#0071e3', '#ff9f0a', '#ff3b30', '#34c759'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    usePointStyle: true,
                                    padding: 16
                                }
                            }
                        }
                    }
                });
            }
        } catch (err) {
            console.error(err);
        }
    }

    const multiImageInput = document.getElementById('multiImageInput');
    const imagePreviewGrid = document.getElementById('imagePreviewGrid');
    if (multiImageInput && imagePreviewGrid) {
        multiImageInput.addEventListener('change', () => {
            imagePreviewGrid.innerHTML = '';
            Array.from(multiImageInput.files || []).forEach((file) => {
                if (!file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = (e) => {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    imagePreviewGrid.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    const activeHeroImage = document.getElementById('activeHeroImage');
    document.querySelectorAll('.js-gallery-switch').forEach((thumb) => {
        thumb.addEventListener('click', () => {
            if (activeHeroImage && thumb.dataset.src) {
                activeHeroImage.src = thumb.dataset.src;
            }
        });
    });

    const catalogEl = document.getElementById('phoneModelsCatalogData');
    const brandSelect = document.getElementById('phoneBrandSelect');
    const modelInput = document.getElementById('phoneModelInput');
    const ramInput = document.getElementById('phoneRamInput');
    const storageInput = document.getElementById('phoneStorageInput');

    if (catalogEl && modelInput) {
        try {
            const models = JSON.parse(catalogEl.textContent);
            modelInput.addEventListener('change', () => {
                const val = modelInput.value.trim().toLowerCase();
                const match = models.find((m) => (m.name || '').toLowerCase() === val);
                if (match) {
                    if (brandSelect && match.brand) brandSelect.value = match.brand;
                    if (ramInput && !ramInput.value && match.default_ram) ramInput.value = match.default_ram;
                    if (storageInput && !storageInput.value && match.default_storage) storageInput.value = match.default_storage;
                }
            });
        } catch (err) {
            console.error(err);
        }
    }
    const salePhoneSelect = document.getElementById('salePhoneSelect');
    const saleItemReview = document.getElementById('saleItemReview');
    const saleItemReviewed = document.getElementById('saleItemReviewed');
    const salePriceInput = document.getElementById('salePriceInput');
    const saleExpenseInput = document.getElementById('saleExpenseInput');
    const saleDealTypeSelect = document.getElementById('saleDealTypeSelect');
    const reservationFields = document.getElementById('reservationFields');
    const downpaymentInput = document.getElementById('downpaymentInput');
    const reservationDeadlineInput = document.getElementById('reservationDeadlineInput');
    const personalWarrantyField = document.getElementById('personalWarrantyField');
    const personalWarrantyDaysInput = document.getElementById('personalWarrantyDaysInput');
    const salePreviewCost = document.getElementById('salePreviewCost');
    const salePreviewFloor = document.getElementById('salePreviewFloor');
    const salePreviewProfit = document.getElementById('salePreviewProfit');
    const salePreviewRoi = document.getElementById('salePreviewRoi');

    const updateSaleItemReview = () => {
        if (!salePhoneSelect || !saleItemReview || !saleItemReviewed) return;
        const opt = salePhoneSelect.options[salePhoneSelect.selectedIndex];
        const hasSelection = Boolean(salePhoneSelect.value && opt);
        saleItemReview.classList.toggle('d-none', !hasSelection);
        saleItemReviewed.disabled = !hasSelection;
        saleItemReviewed.checked = false;
        if (!hasSelection) return;

        const values = {
            Category: opt.dataset.category,
            Brand: opt.dataset.brand,
            Model: opt.dataset.model,
            Ram: opt.dataset.ram,
            Storage: opt.dataset.storage,
            Color: opt.dataset.color,
            Condition: opt.dataset.condition,
            Imei: opt.dataset.imei,
            Serial: opt.dataset.serial,
            Asking: opt.dataset.reviewAsking,
            Floor: opt.dataset.reviewFloor,
            Cost: opt.dataset.reviewCost
        };
        const fields = {
            Category: 'saleReviewCategory', Brand: 'saleReviewBrand', Model: 'saleReviewModel',
            Ram: 'saleReviewRam', Storage: 'saleReviewStorage', Color: 'saleReviewColor',
            Condition: 'saleReviewCondition', Imei: 'saleReviewImei', Serial: 'saleReviewSerial',
            Asking: 'saleReviewAsking', Floor: 'saleReviewFloor', Cost: 'saleReviewCost'
        };
        Object.entries(fields).forEach(([key, id]) => {
            const element = document.getElementById(id);
            if (element) element.textContent = values[key] || 'Not set';
        });
        const isPhone = opt.dataset.category === 'Phone';
        document.getElementById('saleReviewRamWrap')?.classList.toggle('d-none', !isPhone);
        document.getElementById('saleReviewStorageWrap')?.classList.toggle('d-none', !isPhone);
    };

    const updateSaleCalculator = () => {
        if (!salePhoneSelect) return;
        const opt = salePhoneSelect.options[salePhoneSelect.selectedIndex];
        const cost = parseFloat(opt?.dataset?.cost || '0') || 0;
        const floor = parseFloat(opt?.dataset?.floor || '0') || 0;
        const price = parseFloat(salePriceInput?.value || '0') || 0;
        const exp = parseFloat(saleExpenseInput?.value || '0') || 0;
        const profit = price - cost - exp;
        const roi = cost > 0 ? ((profit / cost) * 100).toFixed(1) : '0.0';
        const margin = price > 0 ? ((profit / price) * 100).toFixed(1) : '0.0';

        if (salePreviewCost) salePreviewCost.textContent = cost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (salePreviewFloor) salePreviewFloor.textContent = floor.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (salePreviewProfit) {
            salePreviewProfit.textContent = profit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            salePreviewProfit.classList.toggle('text-success', profit >= 0);
            salePreviewProfit.classList.toggle('text-danger', profit < 0);
        }
        if (salePreviewRoi) salePreviewRoi.textContent = `${roi}% / ${margin}%`;
    };

    if (salePhoneSelect) {
        salePhoneSelect.addEventListener('change', () => {
            const opt = salePhoneSelect.options[salePhoneSelect.selectedIndex];
            const asking = opt?.dataset?.asking || '';
            if (salePriceInput && asking) {
                salePriceInput.value = asking;
            }
            updateSaleCalculator();
            updateSaleItemReview();
        });
        if (salePhoneSelect.value) {
            const opt = salePhoneSelect.options[salePhoneSelect.selectedIndex];
            if (salePriceInput && !salePriceInput.value && opt?.dataset?.asking) {
                salePriceInput.value = opt.dataset.asking;
            }
            updateSaleCalculator();
            updateSaleItemReview();
        }
    }
    if (salePriceInput) salePriceInput.addEventListener('input', updateSaleCalculator);
    if (saleExpenseInput) saleExpenseInput.addEventListener('input', updateSaleCalculator);

    const updateSaleDealType = () => {
        const isReserved = saleDealTypeSelect?.value === 'reserved';
        if (reservationFields) reservationFields.classList.toggle('d-none', !isReserved);
        if (downpaymentInput) downpaymentInput.required = isReserved;
        if (reservationDeadlineInput) reservationDeadlineInput.required = isReserved;
        if (personalWarrantyField) personalWarrantyField.classList.toggle('d-none', isReserved);
        if (personalWarrantyDaysInput) personalWarrantyDaysInput.disabled = isReserved;
    };
    if (saleDealTypeSelect) {
        saleDealTypeSelect.addEventListener('change', updateSaleDealType);
        updateSaleDealType();
    }

    document.querySelectorAll('.js-confirm-sale').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (saleItemReviewed && !saleItemReviewed.checked) {
                event.preventDefault();
                saleItemReviewed.reportValidity();
                return;
            }
            const dealType = form.querySelector('[name="deal_type"]')?.value || 'direct_sale';
            const warrantyInput = form.querySelector('[name="buyer_warranty_days"]');
            const warrantyDays = warrantyInput && !warrantyInput.disabled ? (warrantyInput.value || '0') : '0';
            const message = dealType === 'reserved'
                ? 'Confirm this reservation? The unit will be held until its deadline; it is not sold yet.'
                : `Finalize this sale with ${warrantyDays} days of Personal Warranty? The unit will be marked Sold. Sale details cannot be edited afterward; covered returns or swaps can be processed from Warranty.`;
            if (!window.confirm(message)) event.preventDefault();
        });
    });

    const tradeOutgoingSelect = document.getElementById('tradeOutgoingSelect');
    const tradeOutgoingValue = document.getElementById('tradeOutgoingValue');
    const tradeSellingExpInput = document.getElementById('tradeSellingExpInput');
    const tradeActualCashInput = document.getElementById('tradeActualCashInput');
    const tradeCashDiffLabel = document.getElementById('tradeCashDiffLabel');
    const tradeProfitLabel = document.getElementById('tradeProfitLabel');
    const tradeIncomingProfitLabel = document.getElementById('tradeIncomingProfitLabel');
    const tradeProjectedProfitLabel = document.getElementById('tradeProjectedProfitLabel');
    const tradeCurrency = tradeCashDiffLabel?.dataset?.currency || tradeProfitLabel?.dataset?.currency || '';
    const incomingTradeContainer = document.getElementById('incomingTradeUnitsContainer');
    const addIncomingTradeRowBtn = document.getElementById('addIncomingTradeRowBtn');

    const updateTradeCalculator = () => {
        if (!tradeOutgoingSelect) return;
        const opt = tradeOutgoingSelect.options[tradeOutgoingSelect.selectedIndex];
        const outCost = parseFloat(opt?.dataset?.cost || '0') || 0;
        const outAgreed = parseFloat(tradeOutgoingValue?.value || '0') || 0;
        const sellExp = parseFloat(tradeSellingExpInput?.value || '0') || 0;

        let inTotal = 0;
        let incomingPotentialProfit = 0;
        incomingTradeContainer?.querySelectorAll('.trade-in-unit-row').forEach((row) => {
            const valueInput = row.querySelector('.js-trade-in-val');
            const askingInput = row.querySelector('.js-trade-in-asking');
            const value = parseFloat(valueInput?.value || '0') || 0;
            const asking = parseFloat(askingInput?.value || '') || value;
            inTotal += value;

            const itemType = row.querySelector('.js-trade-item-type')?.value || 'phone';
            const logToInventory = row.querySelector('[name="in_log_to_inventory[]"]')?.value === '1';
            if (itemType !== 'other' || logToInventory) {
                incomingPotentialProfit += asking - value;
            }
        });

        const diff = outAgreed - inTotal;
        const absDiff = Math.abs(diff);
        if (tradeCashDiffLabel) {
            if (diff > 0) {
                tradeCashDiffLabel.textContent = `Customer Pays You: +${tradeCurrency}${absDiff.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            } else if (diff < 0) {
                tradeCashDiffLabel.textContent = `You Pay the Customer: -${tradeCurrency}${absDiff.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
            } else {
                tradeCashDiffLabel.textContent = `Even Swap (${tradeCurrency}0.00)`;
            }
        }
        if (tradeActualCashInput) {
            tradeActualCashInput.value = absDiff.toFixed(2);
        }

        const realizedProfit = outAgreed - outCost - sellExp;
        if (tradeProfitLabel) {
            tradeProfitLabel.textContent = tradeCurrency + realizedProfit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            tradeProfitLabel.classList.toggle('text-success', realizedProfit >= 0);
            tradeProfitLabel.classList.toggle('text-danger', realizedProfit < 0);
        }
        if (tradeIncomingProfitLabel) {
            tradeIncomingProfitLabel.textContent = tradeCurrency + incomingPotentialProfit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            tradeIncomingProfitLabel.classList.toggle('text-success', incomingPotentialProfit >= 0);
            tradeIncomingProfitLabel.classList.toggle('text-danger', incomingPotentialProfit < 0);
        }
        if (tradeProjectedProfitLabel) {
            const projectedProfit = realizedProfit + incomingPotentialProfit;
            tradeProjectedProfitLabel.textContent = tradeCurrency + projectedProfit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            tradeProjectedProfitLabel.classList.toggle('text-success', projectedProfit >= 0);
            tradeProjectedProfitLabel.classList.toggle('text-danger', projectedProfit < 0);
        }
    };

    if (tradeOutgoingSelect) {
        tradeOutgoingSelect.addEventListener('change', () => {
            const opt = tradeOutgoingSelect.options[tradeOutgoingSelect.selectedIndex];
            if (tradeOutgoingValue && opt?.dataset?.asking) {
                tradeOutgoingValue.value = opt.dataset.asking;
            }
            updateTradeCalculator();
        });
    }
    if (tradeOutgoingValue) tradeOutgoingValue.addEventListener('input', updateTradeCalculator);
    if (tradeSellingExpInput) tradeSellingExpInput.addEventListener('input', updateTradeCalculator);
    if (incomingTradeContainer) {
        incomingTradeContainer.addEventListener('input', (e) => {
            if (e.target && (e.target.classList.contains('js-trade-in-val') || e.target.classList.contains('js-trade-in-asking'))) {
                updateTradeCalculator();
            }
        });

        const updateTradeRowType = (row) => {
            const isOther = row.querySelector('.js-trade-item-type')?.value === 'other';
            row.querySelectorAll('.js-trade-phone-fields').forEach((field) => {
                field.classList.toggle('d-none', isOther);
                field.querySelectorAll('[data-required="true"]').forEach((input) => {
                    input.required = !isOther;
                });
            });
            row.querySelectorAll('.js-trade-other-fields').forEach((field) => {
                field.classList.toggle('d-none', !isOther);
                field.querySelectorAll('[data-required="true"]').forEach((input) => {
                    input.required = isOther;
                });
            });
        };

        const updateTradeRows = () => {
            const rows = incomingTradeContainer.querySelectorAll('.trade-in-unit-row');
            rows.forEach((row) => {
                updateTradeRowType(row);
                const removeButton = row.querySelector('.js-remove-trade-row');
                if (removeButton) removeButton.disabled = rows.length === 1;
            });
        };

        incomingTradeContainer.addEventListener('change', (e) => {
            if (e.target?.classList.contains('js-trade-item-type')) {
                updateTradeRowType(e.target.closest('.trade-in-unit-row'));
                updateTradeCalculator();
            } else if (e.target?.name === 'in_log_to_inventory[]') {
                updateTradeCalculator();
            }
        });

        incomingTradeContainer.addEventListener('click', (e) => {
            const removeButton = e.target.closest('.js-remove-trade-row');
            if (!removeButton || incomingTradeContainer.querySelectorAll('.trade-in-unit-row').length === 1) return;
            removeButton.closest('.trade-in-unit-row').remove();
            updateTradeRows();
            updateTradeCalculator();
        });

        updateTradeRows();
    }
    if (addIncomingTradeRowBtn && incomingTradeContainer) {
        addIncomingTradeRowBtn.addEventListener('click', () => {
            const firstRow = incomingTradeContainer.querySelector('.trade-in-unit-row');
            if (!firstRow) return;
            const clone = firstRow.cloneNode(true);
            clone.querySelectorAll('input').forEach((inp) => {
                if (inp.name === 'in_battery_health[]') inp.value = '90';
                else inp.value = '';
            });
            clone.querySelectorAll('select').forEach((select) => {
                if (select.name === 'in_item_type[]') select.value = 'phone';
                else if (select.name === 'in_condition[]') select.value = 'Excellent';
                else select.selectedIndex = 0;
            });
            incomingTradeContainer.appendChild(clone);
            incomingTradeContainer.querySelectorAll('.trade-in-unit-row').forEach((row) => {
                row.querySelector('.js-remove-trade-row').disabled = false;
            });
            clone.querySelectorAll('.js-trade-phone-fields').forEach((field) => field.classList.remove('d-none'));
            clone.querySelectorAll('.js-trade-other-fields').forEach((field) => field.classList.add('d-none'));
            clone.querySelectorAll('.js-trade-phone-fields [data-required="true"]').forEach((input) => {
                input.required = true;
            });
            clone.querySelectorAll('.js-trade-other-fields [data-required="true"]').forEach((input) => {
                input.required = false;
            });
            updateTradeCalculator();
        });
    }

    document.querySelectorAll('.js-open-settle').forEach((btn) => {
        btn.addEventListener('click', () => {
            const txId = btn.dataset.txId || '';
            const bal = btn.dataset.balance || '0.00';
            const idInput = document.getElementById('settleTxIdInput');
            const dispInput = document.getElementById('settleTxDisplay');
            const amtInput = document.getElementById('settleAmountInput');
            if (idInput) idInput.value = txId;
            if (dispInput) dispInput.value = txId;
            if (amtInput) amtInput.value = bal;
        });
    });
    const calcBuyResale = document.getElementById('calcBuyResale');
    const calcBuyRepair = document.getElementById('calcBuyRepair');
    const calcBuyRoi = document.getElementById('calcBuyRoi');
    const calcBuyFees = document.getElementById('calcBuyFees');
    const calcBuyResult = document.getElementById('calcBuyResult');
    const calcBuyProfit = document.getElementById('calcBuyProfit');

    const runBuyOfferCalc = () => {
        if (!calcBuyResale) return;
        const resale = parseFloat(calcBuyResale.value || '0') || 0;
        const repair = parseFloat(calcBuyRepair?.value || '0') || 0;
        const roiPct = parseFloat(calcBuyRoi?.value || '0') || 0;
        const fees = parseFloat(calcBuyFees?.value || '0') || 0;

        const netProceeds = Math.max(0, resale - fees);
        const maxTotalCost = roiPct > -100 ? netProceeds / (1 + (roiPct / 100)) : netProceeds;
        const maxOffer = Math.max(0, maxTotalCost - repair);
        const targetProfit = Math.max(0, netProceeds - (maxOffer + repair));

        if (calcBuyResult) calcBuyResult.textContent = maxOffer.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (calcBuyProfit) calcBuyProfit.textContent = targetProfit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    [calcBuyResale, calcBuyRepair, calcBuyRoi, calcBuyFees].forEach((el) => {
        if (el) el.addEventListener('input', runBuyOfferCalc);
    });

    const calcTargetCost = document.getElementById('calcTargetCost');
    const calcTargetProfit = document.getElementById('calcTargetProfit');
    const calcTargetFees = document.getElementById('calcTargetFees');
    const calcTargetPriceResult = document.getElementById('calcTargetPriceResult');
    const calcTargetRoiResult = document.getElementById('calcTargetRoiResult');

    const runTargetProfitCalc = () => {
        if (!calcTargetCost) return;
        const cost = parseFloat(calcTargetCost.value || '0') || 0;
        const profit = parseFloat(calcTargetProfit?.value || '0') || 0;
        const fees = parseFloat(calcTargetFees?.value || '0') || 0;

        const requiredPrice = cost + profit + fees;
        const roi = cost > 0 ? ((profit / cost) * 100).toFixed(1) : '0.0';
        const margin = requiredPrice > 0 ? ((profit / requiredPrice) * 100).toFixed(1) : '0.0';

        if (calcTargetPriceResult) calcTargetPriceResult.textContent = requiredPrice.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (calcTargetRoiResult) calcTargetRoiResult.textContent = `${roi}% / ${margin}%`;
    };

    [calcTargetCost, calcTargetProfit, calcTargetFees].forEach((el) => {
        if (el) el.addEventListener('input', runTargetProfitCalc);
    });

    const calcSwapOutCost = document.getElementById('calcSwapOutCost');
    const calcSwapOutVal = document.getElementById('calcSwapOutVal');
    const calcSwapInVal = document.getElementById('calcSwapInVal');
    const calcSwapInResale = document.getElementById('calcSwapInResale');
    const calcSwapCashResult = document.getElementById('calcSwapCashResult');
    const calcSwapTotalProfit = document.getElementById('calcSwapTotalProfit');

    const runSwapSimulator = () => {
        if (!calcSwapOutCost) return;
        const outCost = parseFloat(calcSwapOutCost.value || '0') || 0;
        const outVal = parseFloat(calcSwapOutVal?.value || '0') || 0;
        const inVal = parseFloat(calcSwapInVal?.value || '0') || 0;
        const inResale = parseFloat(calcSwapInResale?.value || '0') || 0;

        const cashDiff = outVal - inVal;
        const immediateProfit = outVal - outCost;
        const resaleUpside = inResale > 0 ? (inResale - inVal) : 0;
        const totalProjected = immediateProfit + resaleUpside;

        if (calcSwapCashResult) {
            const prefix = cashDiff > 0 ? '+' : '';
            calcSwapCashResult.textContent = prefix + cashDiff.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        if (calcSwapTotalProfit) {
            calcSwapTotalProfit.textContent = totalProjected.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    };

    [calcSwapOutCost, calcSwapOutVal, calcSwapInVal, calcSwapInResale].forEach((el) => {
        if (el) el.addEventListener('input', runSwapSimulator);
    });

    document.querySelectorAll('.js-open-reprice').forEach((btn) => {
        btn.addEventListener('click', () => {
            const idInp = document.getElementById('repricePhoneIdInput');
            const lblInp = document.getElementById('repriceDeviceLabel');
            const askInp = document.getElementById('repriceAskingInput');
            const minInp = document.getElementById('repriceMinInput');
            if (idInp) idInp.value = btn.dataset.phoneId || '';
            if (lblInp) lblInp.value = btn.dataset.label || '';
            if (askInp) askInp.value = btn.dataset.asking || '';
            if (minInp) minInp.value = btn.dataset.min || '';
        });
    });
    const analyticsEl = document.getElementById('analyticsChartData');
    if (analyticsEl && window.Chart) {
        try {
            const data = JSON.parse(analyticsEl.textContent);
            const palette = ['#0071e3', '#34c759', '#ff9f0a', '#5856d6', '#ff3b30', '#00c7be', '#af52de', '#ff2d55'];

            const mProfitCtx = document.getElementById('analyticsMonthlyProfitChart');
            if (mProfitCtx) {
                new Chart(mProfitCtx, {
                    type: 'line',
                    data: {
                        labels: data.months || [],
                        datasets: [{
                            label: 'Net Profit (' + (data.currency || '₱') + ')',
                            data: data.monthlyProfit || [],
                            borderColor: '#0071e3',
                            backgroundColor: 'rgba(0, 113, 227, 0.12)',
                            fill: true,
                            tension: 0.35,
                            pointRadius: 3
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true }, x: { grid: { display: false } } }
                    }
                });
            }

            const pVsSCtx = document.getElementById('analyticsPurchaseVsSalesChart');
            if (pVsSCtx) {
                new Chart(pVsSCtx, {
                    type: 'bar',
                    data: {
                        labels: data.months || [],
                        datasets: [
                            {
                                label: 'Purchases',
                                data: data.monthlyPurchase || [],
                                backgroundColor: '#ff9f0a',
                                borderRadius: 6
                            },
                            {
                                label: 'Sales Revenue',
                                data: data.monthlySales || [],
                                backgroundColor: '#34c759',
                                borderRadius: 6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: { y: { beginAtZero: true }, x: { grid: { display: false } } }
                    }
                });
            }

            const pBrandCtx = document.getElementById('analyticsProfitBrandChart');
            if (pBrandCtx) {
                new Chart(pBrandCtx, {
                    type: 'bar',
                    data: {
                        labels: data.brandLabels || [],
                        datasets: [{
                            label: 'Net Profit',
                            data: data.brandProfits || [],
                            backgroundColor: palette,
                            borderRadius: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true }, x: { grid: { display: false } } }
                    }
                });
            }

            const pModelCtx = document.getElementById('analyticsProfitModelChart');
            if (pModelCtx) {
                new Chart(pModelCtx, {
                    type: 'bar',
                    data: {
                        labels: data.modelLabels || [],
                        datasets: [{
                            label: 'Net Profit',
                            data: data.modelProfits || [],
                            backgroundColor: '#5856d6',
                            borderRadius: 8
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true }, y: { grid: { display: false } } }
                    }
                });
            }

            const expCtx = document.getElementById('analyticsExpenseChart');
            if (expCtx) {
                new Chart(expCtx, {
                    type: 'doughnut',
                    data: {
                        labels: data.expenseLabels || [],
                        datasets: [{
                            data: data.expenseValues || [],
                            backgroundColor: palette,
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: { legend: { position: 'bottom' } }
                    }
                });
            }

            const invBrandCtx = document.getElementById('analyticsInventoryBrandChart');
            if (invBrandCtx) {
                new Chart(invBrandCtx, {
                    type: 'doughnut',
                    data: {
                        labels: data.invBrandLabels || [],
                        datasets: [{
                            data: data.invBrandCounts || [],
                            backgroundColor: palette,
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: { legend: { position: 'bottom' } }
                    }
                });
            }
        } catch (err) {
            console.error(err);
        }
    }
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const iconMoon = document.getElementById('themeIconMoon');
    const iconSun = document.getElementById('themeIconSun');

    const syncThemeIcons = (theme) => {
        if (!iconMoon || !iconSun) return;
        if (theme === 'dark') {
            iconMoon.classList.add('d-none');
            iconSun.classList.remove('d-none');
        } else {
            iconSun.classList.add('d-none');
            iconMoon.classList.remove('d-none');
        }
    };

    const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    syncThemeIcons(currentTheme);

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const active = document.documentElement.getAttribute('data-theme') || 'light';
            const next = active === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            document.documentElement.setAttribute('data-bs-theme', next);
            localStorage.setItem('phoneflip_theme', next);
            syncThemeIcons(next);
        });
    }
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const loginPasswordInput = document.getElementById('loginPasswordInput');
    const passwordEyeShow = document.getElementById('passwordEyeShow');
    const passwordEyeHide = document.getElementById('passwordEyeHide');

    if (togglePasswordBtn && loginPasswordInput) {
        togglePasswordBtn.addEventListener('click', () => {
            const isHidden = loginPasswordInput.type === 'password';
            loginPasswordInput.type = isHidden ? 'text' : 'password';

            if (passwordEyeShow && passwordEyeHide) {
                passwordEyeShow.classList.toggle('d-none', isHidden);
                passwordEyeHide.classList.toggle('d-none', !isHidden);
            }

            togglePasswordBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
            loginPasswordInput.focus();
        });
    }
    const logoutModalEl = document.getElementById('logoutConfirmModal');
    if (logoutModalEl && window.bootstrap) {
        const logoutModal = bootstrap.Modal.getOrCreateInstance(logoutModalEl);

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('a[href*="action=logout"], [data-logout-trigger]');
            if (!trigger) return;

            e.preventDefault();
            e.stopImmediatePropagation();
            logoutModal.show();
        }, true);

        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.id === 'logoutConfirmForm') return;

            const actionInput = form.querySelector('input[name="action"][value="logout"]');
            if (actionInput) {
                e.preventDefault();
                e.stopImmediatePropagation();
                logoutModal.show();
            }
        }, true);
    }
    // Quick-Fill Purchase Form from Phone Template
    const tplSelect = document.getElementById('purchaseTemplateSelect');
    if (tplSelect) {
        tplSelect.addEventListener('change', () => {
            const opt = tplSelect.options[tplSelect.selectedIndex];
            if (!opt || !opt.value) return;
            const form = tplSelect.closest('form');
            if (!form) return;

            const brandInput = form.querySelector('[name="brand"]');
            const modelInput = form.querySelector('[name="model"]');
            const ramInput   = form.querySelector('[name="ram"]');
            const romInput   = form.querySelector('[name="rom"]') || form.querySelector('[name="storage"]');

            if (brandInput) brandInput.value = opt.dataset.brand || '';
            if (modelInput) modelInput.value = opt.dataset.model || '';
            if (ramInput)   ramInput.value   = opt.dataset.ram || '';
            if (romInput)   romInput.value   = opt.dataset.rom || '';
        });
    }

    document.querySelectorAll('.js-warranty-replacement-select').forEach((select) => {
        select.addEventListener('change', () => {
            const priceInput = select.closest('form')?.querySelector('.js-warranty-replacement-price');
            const option = select.options[select.selectedIndex];
            if (priceInput && option?.dataset?.asking) priceInput.value = option.dataset.asking;
        });
    });

    document.querySelectorAll('.js-warranty-refund-preview').forEach((preview) => {
        const form = preview.closest('form');
        if (!form) return;
        const updateRefundPreview = () => {
            const original = Math.max(0, parseInt(preview.dataset.originalCents || '0', 10) || 0) / 100;
            const mode = form.querySelector('.js-warranty-refund-mode')?.value || 'full';
            const deduction = Math.max(0, parseFloat(form.querySelector('.js-warranty-deduction')?.value || '0') || 0);
            const refund = mode === 'partial' ? Math.max(0, original - deduction) : original;
            const currency = preview.dataset.currency || '';
            preview.textContent = `Estimated refund: ${currency}${refund.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        };
        form.querySelector('.js-warranty-refund-mode')?.addEventListener('change', updateRefundPreview);
        form.querySelector('.js-warranty-deduction')?.addEventListener('input', updateRefundPreview);
        updateRefundPreview();
    });

    // Collapsible Intake Expense
    const expenseToggle = document.getElementById('toggleIntakeExpense');
    const expenseBox    = document.getElementById('intakeExpenseFields');
    if (expenseToggle && expenseBox) {
        expenseToggle.addEventListener('change', () => {
            expenseBox.classList.toggle('d-none', !expenseToggle.checked);
        });
    }

    /* ============================================
       MOBILE ENHANCEMENTS
       ============================================ */

    // Make modals fullscreen on mobile
    function enhanceModalsForMobile() {
        const modals = document.querySelectorAll('.modal');
        const isMobile = window.innerWidth < 576;
        
        modals.forEach(modal => {
            const dialog = modal.querySelector('.modal-dialog');
            if (!dialog) return;
            
            if (isMobile) {
                dialog.classList.add('modal-fullscreen-sm-down');
            } else {
                dialog.classList.remove('modal-fullscreen-sm-down');
            }
        });
    }

    // Run on load
    enhanceModalsForMobile();
    
    // Run on resize
    let modalResizeTimeout;
    window.addEventListener('resize', () => {
        clearTimeout(modalResizeTimeout);
        modalResizeTimeout = setTimeout(enhanceModalsForMobile, 150);
    });

    // Chart resize handler for orientation change
    function handleChartResize() {
        if (window.Chart) {
            Chart.helpers.each(Chart.instances, (instance) => {
                if (instance && instance.resize) {
                    instance.resize();
                }
            });
        }
    }

    window.addEventListener('orientationchange', () => {
        setTimeout(handleChartResize, 300);
    });

    window.addEventListener('resize', () => {
        clearTimeout(window.chartResizeTimeout);
        window.chartResizeTimeout = setTimeout(handleChartResize, 150);
    });

    // Enhance forms for mobile
    function enhanceFormsForMobile() {
        // Add proper input modes and autocomplete
        document.querySelectorAll('input[type="text"]').forEach(input => {
            if (!input.hasAttribute('inputmode')) {
                const name = input.name || '';
                const placeholder = input.placeholder || '';
                const lower = (name + ' ' + placeholder).toLowerCase();
                
                if (lower.includes('email')) {
                    input.type = 'email';
                    input.autocomplete = 'email';
                } else if (lower.includes('phone') || lower.includes('mobile') || lower.includes('tel')) {
                    input.type = 'tel';
                    input.autocomplete = 'tel';
                } else if (lower.includes('url') || lower.includes('website')) {
                    input.type = 'url';
                    input.autocomplete = 'url';
                } else if (lower.includes('search')) {
                    input.setAttribute('inputmode', 'search');
                } else if (lower.includes('name')) {
                    input.autocomplete = 'name';
                } else if (lower.includes('address')) {
                    input.autocomplete = 'street-address';
                }
            }
        });

        // Number inputs
        document.querySelectorAll('input[type="number"]').forEach(input => {
            input.setAttribute('inputmode', 'decimal');
        });

        // Prevent zoom on focus for iOS (font-size >= 16px already handled in CSS)
        document.querySelectorAll('input, select, textarea').forEach(el => {
            if (el.style.fontSize === '' && window.getComputedStyle(el).fontSize === '16px') {
                // Already good
            } else if (parseFloat(window.getComputedStyle(el).fontSize) < 16) {
                el.style.fontSize = '16px';
            }
        });
    }

    enhanceFormsForMobile();

    // Table responsive: add data-label attributes for mobile card view
    function enhanceTablesForMobile() {
        document.querySelectorAll('.apple-table').forEach(table => {
            const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
            table.querySelectorAll('tbody tr').forEach(row => {
                row.querySelectorAll('td').forEach((cell, index) => {
                    if (headers[index]) {
                        cell.setAttribute('data-label', headers[index]);
                    }
                });
            });
        });
    }

    enhanceTablesForMobile();

    // Observe for dynamically added tables
    if (window.MutationObserver) {
        new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === 1) { // Element node
                        if (node.matches('.apple-table')) {
                            enhanceTablesForMobile();
                        }
                        node.querySelectorAll('.apple-table').forEach(enhanceTablesForMobile);
                    }
                });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    // Better touch feedback for interactive elements
    function addTouchFeedback() {
        const selector = [
            '.btn',
            '.btn-apple-primary',
            '.btn-apple-secondary',
            '.btn-icon',
            '.nav-item-link',
            '.apple-card.kpi-card',
            '.spec-box',
            '.detail-thumb-card',
            '.status-pill-badge',
            '.link-apple'
        ].join(', ');
        
        const interactiveElements = document.querySelectorAll(selector);
        
        interactiveElements.forEach(el => {
            el.addEventListener('touchstart', () => {
                el.classList.add('touch-active');
            }, { passive: true });
            
            el.addEventListener('touchend', () => {
                setTimeout(() => el.classList.remove('touch-active'), 100);
            }, { passive: true });
            
            el.addEventListener('touchcancel', () => {
                el.classList.remove('touch-active');
            }, { passive: true });
        });
    }

    if (window.matchMedia('(hover: none) and (pointer: coarse)').matches) {
        addTouchFeedback();
    }

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            
            const target = document.querySelector(targetId);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                
                // Close sidebar if open on mobile
                if (window.innerWidth < 992) {
                    closeSidebar();
                }
            }
        });
    });

    // Lazy load images in image preview grids
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                        observer.unobserve(img);
                    }
                }
            });
        }, { rootMargin: '50px' });

        document.querySelectorAll('.image-preview-grid img[data-src], .detail-thumb-img[data-src]').forEach(img => {
            imageObserver.observe(img);
        });
    }

    // Add loading state to forms on submit
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"], input[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.classList.add('is-submitting');
                submitBtn.disabled = true;
                
                // Re-enable after 10s as fallback
                setTimeout(() => {
                    submitBtn.classList.remove('is-submitting');
                    submitBtn.disabled = false;
                }, 10000);
            }
        });
    });

    // Clean up submitting state on page hide
    window.addEventListener('pagehide', () => {
        document.querySelectorAll('.is-submitting').forEach(btn => {
            btn.classList.remove('is-submitting');
            btn.disabled = false;
        });
    });
});