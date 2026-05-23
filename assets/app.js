(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.candyBoxData === 'undefined') {
            return;
        }

        var root = document.getElementById('candy-box-builder-wrapper');
        var list = document.getElementById('candy-list-container');
        if (!root || !list) {
            return;
        }

        var data = window.candyBoxData;
        var candies = Array.isArray(data.candies) ? data.candies : [];
        var strings = data.strings || {};
        var currency = data.currency || 'YER';
        var isRTL = !!data.isRTL;
        var locale = data.locale === 'ar' ? 'ar-SA' : undefined;
        var allocations = {};
        var activeTargetBudget = null;

        root.dir = isRTL ? 'rtl' : 'ltr';
        root.classList.toggle('candy-rtl', isRTL);
        root.classList.toggle('candy-ltr', !isRTL);

        var refs = {
            brand: document.getElementById('cbb-brand-title'),
            subtitle: document.getElementById('cbb-subtitle'),
            chooseTitle: document.getElementById('cbb-choose-title'),
            chooseDescription: document.getElementById('cbb-choose-description'),
            goalLabel: document.getElementById('cbb-goal-label'),
            allocatedLabel: document.getElementById('cbb-allocated-label'),
            limitLabel: document.getElementById('cbb-limit-label'),
            jarTitle: document.getElementById('cbb-jar-title'),
            summaryTitle: document.getElementById('cbb-summary-title'),
            totalPriceLabel: document.getElementById('cbb-total-price-label'),
            totalWeightLabel: document.getElementById('cbb-total-weight-label'),
            currencyUnit: document.getElementById('cbb-currency-unit'),
            weightUnit: document.getElementById('cbb-weight-unit'),
            budgetOptions: document.getElementById('candy-budget-options'),
            progressContainer: document.getElementById('candy-budget-progress-container'),
            allocatedBudget: document.getElementById('candy-allocated-budget'),
            limitBudget: document.getElementById('candy-limit-budget'),
            progressBar: document.getElementById('candy-budget-progress-bar'),
            jarLayers: document.getElementById('candy-jar-contents-layers'),
            emptyJar: document.getElementById('candy-empty-jar-message'),
            totalPrice: document.getElementById('candy-total-price-val'),
            totalWeight: document.getElementById('candy-total-weight-val'),
            hiddenComposition: document.getElementById('candy-box-hidden-composition'),
            hiddenTargetBudget: document.getElementById('candy-box-hidden-target-budget'),
            addToCart: document.getElementById('candy-btn-add-to-cart')
        };

        function text(key, fallback) {
            return strings[key] || fallback;
        }

        function formatNumber(value) {
            return Number(value || 0).toLocaleString(undefined, {
                maximumFractionDigits: 2
            });
        }

        function formatLocalizedNumber(value) {
            return Number(value || 0).toLocaleString(locale, {
                maximumFractionDigits: 2
            });
        }

        function setText(element, value) {
            if (element) {
                element.textContent = value;
            }
        }

        function initLabels() {
            setText(refs.brand, text('brand', 'Candy Store'));
            setText(refs.subtitle, text('subtitle', 'Design your custom candy box by budget.'));
            setText(refs.chooseTitle, text('chooseTitle', '1. Choose candies and budgets'));
            setText(refs.chooseDescription, text('chooseDescription', 'Enter a budget for each candy.'));
            setText(refs.goalLabel, text('goalLabel', 'Select box goal'));
            setText(refs.allocatedLabel, text('allocated', 'Allocated'));
            setText(refs.limitLabel, text('limit', 'Limit'));
            setText(refs.jarTitle, text('jarTitle', '2. Your Candy Jar'));
            setText(refs.emptyJar, text('emptyJar', 'Add candy budgets to fill your jar.'));
            setText(refs.summaryTitle, text('summaryTitle', '3. Box Summary'));
            setText(refs.totalPriceLabel, text('totalPrice', 'Total Price'));
            setText(refs.totalWeightLabel, text('totalWeight', 'Total Weight'));
            setText(refs.currencyUnit, currency);
            setText(refs.weightUnit, text('grams', 'grams'));
            setText(refs.addToCart, text('addToCart', 'Add Custom Box to Cart'));
            if (refs.hiddenTargetBudget) {
                refs.hiddenTargetBudget.value = text('customMix', 'Custom Mix');
            }
        }

        function renderBudgetButtons() {
            if (!refs.budgetOptions) {
                return;
            }

            var presets = [
                { value: 'custom', label: text('customMix', 'Custom Mix') },
                { value: '500', label: formatLocalizedNumber(500) + ' ' + currency },
                { value: '1000', label: formatLocalizedNumber(1000) + ' ' + currency },
                { value: '2000', label: formatLocalizedNumber(2000) + ' ' + currency }
            ];

            refs.budgetOptions.textContent = '';
            presets.forEach(function (preset, index) {
                var button = document.createElement('button');
                button.type = 'button';
                button.className = 'candy-budget-btn' + (index === 0 ? ' active' : '');
                button.dataset.budget = preset.value;
                button.textContent = preset.label;
                button.addEventListener('click', function () {
                    selectBudget(button, preset.value, preset.label);
                });
                refs.budgetOptions.appendChild(button);
            });
        }

        function selectBudget(button, value, label) {
            Array.prototype.forEach.call(document.querySelectorAll('.candy-budget-btn'), function (item) {
                item.classList.remove('active');
            });
            button.classList.add('active');

            if (value === 'custom') {
                activeTargetBudget = null;
                if (refs.hiddenTargetBudget) {
                    refs.hiddenTargetBudget.value = label;
                }
                if (refs.progressContainer) {
                    refs.progressContainer.classList.add('candy-hidden');
                }
            } else {
                activeTargetBudget = parseFloat(value);
                if (refs.hiddenTargetBudget) {
                    refs.hiddenTargetBudget.value = label;
                }
                if (refs.limitBudget) {
                    refs.limitBudget.textContent = formatLocalizedNumber(activeTargetBudget) + ' ' + currency;
                }
                if (refs.progressContainer) {
                    refs.progressContainer.classList.remove('candy-hidden');
                }
            }

            enforceBudget();
            updateUI();
        }

        function renderCandyCards() {
            list.textContent = '';

            if (!candies.length) {
                var notice = document.createElement('div');
                notice.className = 'candy-no-products-notice';
                notice.textContent = text('noCandies', 'No candy products are enabled yet.');
                list.appendChild(notice);
                if (refs.addToCart) {
                    refs.addToCart.disabled = true;
                }
                return;
            }

            candies.forEach(function (candy) {
                var id = String(candy.id);
                var pricePerKg = parseFloat(candy.price_per_kg) || 0;
                var pricePerGram = pricePerKg / 1000;
                allocations[id] = 0;

                var card = document.createElement('div');
                card.className = 'candy-item-card';
                card.id = 'card-' + id;

                var info = document.createElement('div');
                info.className = 'candy-info';

                var icon = document.createElement('div');
                icon.className = 'candy-icon-box';
                icon.style.backgroundColor = candy.color + '20';
                icon.style.color = candy.color;

                if (candy.image_url) {
                    var image = document.createElement('img');
                    image.src = candy.image_url;
                    image.alt = candy.name || '';
                    image.loading = 'lazy';
                    icon.appendChild(image);
                } else {
                    icon.textContent = 'CS';
                }

                var details = document.createElement('div');
                details.className = 'candy-details';

                var titleRow = document.createElement('div');
                titleRow.className = 'candy-title-row';
                var title = document.createElement('h3');
                title.textContent = candy.name;
                titleRow.appendChild(title);

                var description = document.createElement('p');
                description.className = 'candy-desc';
                description.textContent = candy.description || '';

                var rate = document.createElement('span');
                rate.className = 'candy-rate';
                rate.textContent = text('rate', 'Rate') + ': ' + formatLocalizedNumber(pricePerKg) + ' ' + currency + ' ' + text('perKg', 'per kg') + ' (' + formatLocalizedNumber(pricePerGram) + ' ' + currency + ' ' + text('perGram', 'per gram') + ')';

                details.appendChild(titleRow);
                details.appendChild(description);
                details.appendChild(rate);
                info.appendChild(icon);
                info.appendChild(details);

                var controls = document.createElement('div');
                controls.className = 'candy-controls';

                var inputRow = document.createElement('div');
                inputRow.className = 'input-row';

                var prefix = document.createElement('span');
                prefix.className = 'currency-prefix';
                prefix.textContent = currency;

                var numberInput = document.createElement('input');
                numberInput.type = 'number';
                numberInput.className = 'budget-num-input';
                numberInput.id = 'num-' + id;
                numberInput.value = '0';
                numberInput.min = '0';
                numberInput.step = '10';
                numberInput.dataset.candyId = id;

                var weightDisplay = document.createElement('span');
                weightDisplay.className = 'calculated-weight';
                weightDisplay.id = 'weight-display-' + id;
                weightDisplay.textContent = '0 ' + text('grams', 'grams');

                inputRow.appendChild(prefix);
                inputRow.appendChild(numberInput);
                inputRow.appendChild(weightDisplay);

                var sliderRow = document.createElement('div');
                sliderRow.className = 'slider-row';

                var slider = document.createElement('input');
                slider.type = 'range';
                slider.className = 'budget-slider';
                slider.id = 'slider-' + id;
                slider.value = '0';
                slider.min = '0';
                slider.max = '2000';
                slider.step = '10';
                slider.dataset.candyId = id;

                sliderRow.appendChild(slider);
                controls.appendChild(inputRow);
                controls.appendChild(sliderRow);
                card.appendChild(info);
                card.appendChild(controls);
                list.appendChild(card);
            });

            list.addEventListener('input', handleCandyInput);
        }

        function handleCandyInput(event) {
            var target = event.target;
            var candyId = target.dataset ? target.dataset.candyId : null;
            if (!candyId) {
                return;
            }

            var value = parseFloat(target.value) || 0;
            value = Math.max(0, value);
            allocations[candyId] = value;

            var numberInput = document.getElementById('num-' + candyId);
            var slider = document.getElementById('slider-' + candyId);

            if (target.classList.contains('budget-num-input') && slider) {
                slider.value = value;
            }
            if (target.classList.contains('budget-slider') && numberInput) {
                numberInput.value = value;
            }

            enforceBudget(candyId);
            updateUI();
        }

        function enforceBudget(changedId) {
            if (activeTargetBudget === null) {
                return;
            }

            var total = Object.keys(allocations).reduce(function (sum, key) {
                return sum + allocations[key];
            }, 0);

            if (total <= activeTargetBudget) {
                return;
            }

            if (changedId) {
                allocations[changedId] = Math.max(0, allocations[changedId] - (total - activeTargetBudget));
                var numberInput = document.getElementById('num-' + changedId);
                var slider = document.getElementById('slider-' + changedId);
                if (numberInput) {
                    numberInput.value = allocations[changedId];
                }
                if (slider) {
                    slider.value = allocations[changedId];
                }
            }
        }

        function updateUI() {
            var totalPrice = 0;
            var totalWeight = 0;
            var selected = [];

            candies.forEach(function (candy) {
                var id = String(candy.id);
                var budget = allocations[id] || 0;
                var pricePerKg = parseFloat(candy.price_per_kg) || 0;
                var weight = pricePerKg > 0 ? (budget / pricePerKg) * 1000 : 0;
                var card = document.getElementById('card-' + id);
                var weightDisplay = document.getElementById('weight-display-' + id);

                totalPrice += budget;
                totalWeight += weight;

                if (card) {
                    card.classList.toggle('selected', budget > 0);
                }
                if (weightDisplay) {
                    weightDisplay.textContent = weight > 0 ? formatLocalizedNumber(weight.toFixed(1)) + ' ' + text('grams', 'grams') : '0 ' + text('grams', 'grams');
                }
                if (budget > 0) {
                    selected.push({
                        product_id: parseInt(id, 10),
                        budget: budget
                    });
                }
            });

            if (refs.totalPrice) {
                refs.totalPrice.textContent = formatLocalizedNumber(totalPrice);
            }
            if (refs.totalWeight) {
                refs.totalWeight.textContent = formatLocalizedNumber(totalWeight.toFixed(1));
            }
            if (refs.hiddenComposition) {
                refs.hiddenComposition.value = JSON.stringify(selected);
            }
            if (refs.addToCart) {
                refs.addToCart.disabled = totalPrice <= 0;
            }

            updateProgress(totalPrice);
            renderJar(totalWeight);
        }

        function updateProgress(totalPrice) {
            if (activeTargetBudget === null) {
                return;
            }

            if (refs.allocatedBudget) {
                refs.allocatedBudget.textContent = formatLocalizedNumber(totalPrice) + ' ' + currency;
            }
            if (refs.progressBar) {
                var pct = Math.min(100, (totalPrice / activeTargetBudget) * 100);
                refs.progressBar.style.width = pct + '%';
                refs.progressBar.classList.toggle('full', pct >= 100);
            }
        }

        function renderJar(totalWeight) {
            if (!refs.jarLayers) {
                return;
            }

            Array.prototype.forEach.call(refs.jarLayers.querySelectorAll('.jar-candy-layer'), function (layer) {
                layer.remove();
            });

            if (totalWeight <= 0) {
                if (refs.emptyJar) {
                    refs.emptyJar.style.display = '';
                }
                return;
            }

            if (refs.emptyJar) {
                refs.emptyJar.style.display = 'none';
            }

            candies.forEach(function (candy) {
                var id = String(candy.id);
                var budget = allocations[id] || 0;
                var pricePerKg = parseFloat(candy.price_per_kg) || 0;
                var weight = pricePerKg > 0 ? (budget / pricePerKg) * 1000 : 0;
                if (weight <= 0) {
                    return;
                }

                var layer = document.createElement('div');
                layer.className = 'jar-candy-layer';
                layer.style.height = ((weight / totalWeight) * 100) + '%';
                layer.style.backgroundColor = candy.color || '#ff5e7e';

                var bubbles = document.createElement('div');
                bubbles.className = 'layer-bubbles';
                for (var i = 0; i < 3; i += 1) {
                    var bubble = document.createElement('span');
                    bubble.className = 'bubble';
                    bubbles.appendChild(bubble);
                }

                var label = document.createElement('span');
                label.className = 'layer-label';
                label.textContent = candy.name + ' (' + formatLocalizedNumber(weight.toFixed(0)) + ' ' + text('grams', 'grams') + ')';

                layer.appendChild(bubbles);
                layer.appendChild(label);
                refs.jarLayers.appendChild(layer);
            });
        }

        initLabels();
        renderBudgetButtons();
        renderCandyCards();
        updateUI();
    });
}());
