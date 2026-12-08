        const panels = document.querySelectorAll('.wizard-panel');
        const indicators = document.querySelectorAll('[data-step-indicator]');
        const eyebrow = document.querySelector('#stepEyebrow');
        let currentStep = 1;

        function showStep(step) {
            currentStep = step;
            panels.forEach(panel => {
                panel.classList.toggle('hidden', Number(panel.dataset.step) !== step);
            });

            indicators.forEach(item => {
                const value = Number(item.dataset.stepIndicator);
                item.classList.toggle('current', value === step);
                item.classList.toggle('done', value < step);
                item.querySelector('.step').textContent = value < step ? '\u2713' : value;
            });

            eyebrow.textContent = `PASO ${step}`;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        document.querySelector('#loginForm').addEventListener('submit', (e) => {
            e.preventDefault();
            showStep(2);
        });

        document.querySelector('#registerForm').addEventListener('submit', (e) => {
            e.preventDefault();
            document.querySelector('.wizard-panel[data-step="1"]').classList.add('hidden');
            document.querySelector('#accountCreatedPanel').classList.remove('hidden');
        });

        document.querySelector('#goToProfileBtn').addEventListener('click', () => {
            document.querySelector('#accountCreatedPanel').classList.add('hidden');
            showStep(2);
        });

        document.querySelector('#profileForm').addEventListener('submit', (e) => {
            e.preventDefault();
            showStep(3);
        });

        const instrumentForm = document.querySelector('#instrumentForm');
        const instrumentFields = [
            document.querySelector('#bridgeType'),
            document.querySelector('#model'),
            document.querySelector('#pickup'),
            document.querySelector('#strings')
        ];

        instrumentForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const hasInstrumentData = instrumentFields.some(field => field.value.trim() !== '');

            instrumentFields.forEach(field => {
                field.required = hasInstrumentData;
            });

            if (hasInstrumentData && !instrumentForm.checkValidity()) {
                instrumentForm.reportValidity();
                return;
            }

            showStep(4);
        });

        instrumentForm.addEventListener('reset', () => {
            setTimeout(() => {
                instrumentFields.forEach(field => {
                    field.required = false;
                });
            }, 0);
        });

        const selectServicio = document.getElementById('tipoServicio');
        const totalResultado = document.getElementById('totalResultado');

        function calcularTotal() {
            let servicioVal = parseFloat(selectServicio.value) || 0;
            
            let urgenciaVal = 0;
            const radiosUrgencia = document.getElementsByName('urgencia');
            for(let r of radiosUrgencia) {
                if(r.checked) {
                    urgenciaVal = parseFloat(r.value);
                }
            }

            let extrasVal = 0;
            const checkboxesExtras = document.querySelectorAll('input[name="extra"]:checked');
            checkboxesExtras.forEach(cb => {
                extrasVal += parseFloat(cb.value);
            });

            let total = servicioVal + urgenciaVal + extrasVal;
            totalResultado.textContent = "$" + total.toFixed(2) + " MXN";
        }

        selectServicio.addEventListener('change', calcularTotal);
        document.querySelectorAll('input[name="urgencia"]').forEach(radio => radio.addEventListener('change', calcularTotal));
        document.querySelectorAll('input[name="extra"]').forEach(cb => cb.addEventListener('change', calcularTotal));

        document.querySelector('#presupuestoForm').addEventListener('submit', (e) => {
            e.preventDefault();
            calcularTotal();
            document.querySelector('.wizard-panel[data-step="4"]').classList.add('hidden');
            document.querySelector('#successPanel').classList.remove('hidden');
            eyebrow.textContent = 'COMPLETADO';
            indicators.forEach(item => item.classList.add('done'));
        });

        document.querySelectorAll('[data-back]').forEach(button => {
            button.addEventListener('click', () => {
                if(currentStep === 2) {
                    document.querySelector('#accountCreatedPanel').classList.add('hidden');
                }
                showStep(Number(button.dataset.back));
            });
        });

        function configureOtherInstrument(selectId, radioName, otherRadioId, containerSelector) {
            const select = document.getElementById(selectId);
            const otherRadio = document.getElementById(otherRadioId);
            const container = document.querySelector(containerSelector);
            const radios = document.querySelectorAll(`input[name="${radioName}"]`);

            function updateOtherInstrument() {
                const isOther = otherRadio.checked;
                container.classList.toggle('hidden', !isOther);
                select.disabled = !isOther;

                if (isOther && select.value) {
                    otherRadio.value = select.value;
                } else if (!isOther) {
                    select.value = '';
                    otherRadio.value = 'Otro';
                }
            }

            radios.forEach(radio => radio.addEventListener('change', updateOtherInstrument));
            select.addEventListener('change', () => {
                if (select.value) {
                    otherRadio.value = select.value;
                    otherRadio.checked = true;
                }
            });
            updateOtherInstrument();
        }

        configureOtherInstrument('otherInstrumentProfile', 'instrumentType', 'otro', '[data-other-instrument="profile"]');

        showStep(1);

