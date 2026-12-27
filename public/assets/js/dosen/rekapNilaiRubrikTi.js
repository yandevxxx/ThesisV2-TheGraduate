(function () {
    const format = value => Number(value).toLocaleString('id-ID', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    const parseNumber = value => {
        if (value === '' || value === null || value === undefined) return null;
        const parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : null;
    };

    function conversionFor(score, table) {
        if (!table) return null;

        return Array.from(table.querySelectorAll('tbody tr')).find(row => {
            const cells = row.querySelectorAll('td');
            if (cells.length < 4) return false;
            const range = cells[0].textContent.match(/\d+(?:[.,]\d+)?/g);
            if (!range || range.length < 2) return false;
            const minimum = Number(range[0].replace(',', '.'));
            const maximum = Number(range[1].replace(',', '.'));
            return score >= minimum && score <= maximum;
        }) || null;
    }

    function updateForm(form) {
        const cards = Array.from(form.querySelectorAll('.rubric-card'));
        const inputs = Array.from(form.querySelectorAll('input[name^="nilai_kriteria["]'));
        if (!cards.length || !inputs.length) return;

        const table = document.querySelector('.summary-table');
        const summaryBody = table && table.querySelector('tbody');
        const totalRow = summaryBody && summaryBody.querySelector('.summary-number')?.closest('tr');
        const summaryCard = table && table.closest('.card');
        const conversionTable = table
            && table.closest('.row')?.querySelector('.conversion-table');
        const conversionOutput = summaryCard && summaryCard.querySelector('.d-flex strong');
        const conversionStatus = summaryCard && summaryCard.querySelector('.grade-pill');

        const groups = cards.map((card, index) => {
            const groupInputs = Array.from(card.querySelectorAll('input[name^="nilai_kriteria["]'));
            const values = groupInputs.map(input => {
                const value = parseNumber(input.value);
                return value !== null
                    && value >= Number(input.min)
                    && value <= Number(input.max)
                    ? value
                    : null;
            }).filter(value => value !== null);
            const average = values.length
                ? values.reduce((sum, value) => sum + value, 0) / values.length
                : 0;
            const weight = Number(card.dataset.groupWeight
                || groupInputs[0]?.dataset.bobotKelompok
                || 0);

            return {
                card,
                index,
                average,
                weight,
                contribution: average * weight / 100
            };
        });

        const total = groups.reduce((sum, group) => sum + group.contribution, 0);
        const totalWeight = groups.reduce((sum, group) => sum + group.weight, 0);

        groups.forEach(group => {
            const metrics = group.card.querySelectorAll('.rubric-meta strong');
            if (metrics.length >= 2) {
                metrics[0].textContent = format(group.average);
                metrics[1].textContent = format(group.contribution);
            }
        });

        if (summaryBody) {
            if (totalRow) {
                Array.from(summaryBody.querySelectorAll('tr')).forEach(row => {
                    if (row !== totalRow) row.remove();
                });
            } else {
                summaryBody.textContent = '';
            }

            const headers = table.querySelectorAll('thead th');
            if (headers.length >= 4) {
                headers[0].textContent = 'Kelompok Penilaian';
                headers[3].textContent = 'Kontribusi';
            }

            groups.forEach(group => {
                const row = document.createElement('tr');
                const title = group.card.querySelector('.rubric-title');
                const label = title ? title.cloneNode(true) : null;
                if (label) {
                    label.querySelectorAll('.soft-badge').forEach(badge => badge.remove());
                }

                const nameCell = document.createElement('td');
                nameCell.textContent = label ? label.textContent.trim() : `Kelompok ${group.index + 1}`;
                const weightCell = document.createElement('td');
                weightCell.className = 'text-center';
                weightCell.textContent = format(group.weight) + '%';
                const averageCell = document.createElement('td');
                averageCell.className = 'text-center';
                averageCell.textContent = format(group.average);
                const contributionCell = document.createElement('td');
                contributionCell.className = 'text-right';
                contributionCell.textContent = format(group.contribution);

                row.append(nameCell, weightCell, averageCell, contributionCell);
                if (totalRow) summaryBody.insertBefore(row, totalRow);
                else summaryBody.appendChild(row);
            });

            if (totalRow) {
                const cells = totalRow.querySelectorAll('td');
                if (cells.length >= 4) {
                    cells[0].textContent = 'Total Nilai Akhir';
                    cells[1].textContent = format(totalWeight) + '%';
                    cells[2].textContent = '—';
                    cells[3].textContent = format(total);
                }
            }
        }

        if (conversionOutput) conversionOutput.textContent = format(total);
        if (conversionStatus) {
            const result = conversionFor(total, conversionTable);
            const cells = result ? result.querySelectorAll('td') : [];
            conversionStatus.textContent = result
                ? cells[2].textContent.trim() + ' · ' + cells[3].textContent.trim()
                : 'Di luar rentang';
            conversionStatus.className = 'grade-pill ml-1 '
                + (result && cells[3].textContent.trim().toLowerCase() === 'lulus'
                    ? 'grade-high'
                    : 'grade-low');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form').forEach(form => {
            const inputs = Array.from(form.querySelectorAll('input[name^="nilai_kriteria["]'));
            if (!inputs.length) return;

            inputs.forEach(input => input.addEventListener('input', () => updateForm(form)));
            updateForm(form);
        });
    });
})();
