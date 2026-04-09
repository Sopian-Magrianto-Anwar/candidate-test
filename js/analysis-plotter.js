class AnalysisPlotter {
    constructor(containerId) {
        this.containerId = containerId;
        this.chart = null;
    }

    /**
     * Plot equation.
     *
     * @param {Object} data  The equation data {beam : Beam, load : float, equation: Function}
     */
    plot(data) {
        const ctx = document.getElementById(this.containerId).getContext('2d');
        const labels = [];
        const values = [];
        
        // Determine range
        const L1 = data.beam.primarySpan;
        const L2 = data.beam.secondarySpan || 0;
        
        // Use only L1 if simply-supported
        const totalL = (data.condition === 'simply-supported') ? L1 : (L1 + L2);
        
        // Samples
        const steps = 100;
        for (let i = 0; i <= steps; i++) {
            const x = (totalL * i) / steps;
            const result = data.equation(x);
            labels.push(x.toFixed(2));
            values.push(result.y);
        }

        if (this.chart) {
            this.chart.destroy();
        }

        // Determine title and color based on containerId
        let labelName = 'Value';
        if (this.containerId.includes('deflection')) labelName = 'Deflection (mm)';
        if (this.containerId.includes('shear')) labelName = 'Shear Force (kN)';
        if (this.containerId.includes('moment')) labelName = 'Bending Moment (kNm)';

        this.chart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: labelName,
                    data: values,
                    borderColor: 'red',
                    backgroundColor: 'rgba(200, 200, 200, 0.5)',
                    borderWidth: 2,
                    fill: true,
                    pointRadius: 0,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        title: { display: true, text: 'Span (m)' }
                    },
                    y: {
                        title: { display: true, text: labelName }
                    }
                }
            }
        });
    }
}