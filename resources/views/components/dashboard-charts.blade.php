@php
    $chartTitles = [
        'monthly' => 'Pengaduan masuk per bulan',
        'statuses' => 'Status seluruh pengaduan',
        'categories' => 'Pengaduan menurut kategori',
        'roles' => 'Akun pengguna menurut peran',
        'budget' => 'Realisasi vs pagu anggaran',
    ];
    $chartDescriptions = [
        'monthly' => 'Jumlah '.$scopeLabel.' yang dibuat setiap bulan selama 6 bulan terakhir.',
        'statuses' => 'Jumlah '.$scopeLabel.' menurut status terakhir, dihitung dari seluruh waktu.',
        'categories' => 'Jumlah '.$scopeLabel.' untuk setiap kategori selama 6 bulan terakhir.',
        'roles' => 'Jumlah akun terdaftar saat ini untuk setiap peran.',
        'budget' => 'Belanja yang sudah tercatat dibandingkan pagu anggaran tahun berjalan.',
    ];
@endphp

<div class="row g-4 mb-4 dashboard-charts" data-reveal="bottom">
    @foreach ($charts as $chartKey => $chart)
        @php($chartId = $chartPrefix.'-'.\Illuminate\Support\Str::kebab($chartKey).'-chart')
        <div class="col-lg-6">
            <section class="card shadow-sm border-0 h-100 dashboard-chart-card" aria-labelledby="{{ $chartId }}-title">
                <div class="card-header">
                    <h2 class="h6 mb-1" id="{{ $chartId }}-title">{{ $chartTitles[$chartKey] }}</h2>
                    <p class="small text-muted mb-0">{{ $chartDescriptions[$chartKey] }}</p>
                </div>
                <div class="card-body">
                    @if (array_sum($chart['values']) === 0 && $chartKey !== 'monthly')
                        <p class="dashboard-chart-empty">Belum ada data untuk ditampilkan.</p>
                    @else
                        <div class="dashboard-chart-frame">
                            <canvas id="{{ $chartId }}" aria-label="{{ $chartTitles[$chartKey] }}. {{ $chartDescriptions[$chartKey] }}" role="img"></canvas>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    @endforeach
</div>

<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script>
    const dashboardChartData = {{ \Illuminate\Support\Js::from($charts) }};
    const dashboardChartPrefix = {{ \Illuminate\Support\Js::from($chartPrefix) }};
    const dashboardChartPalette = ['#d99d00', '#247ba0', '#70c1b3', '#f25f5c', '#50514f', '#b2dbbf'];
    const dashboardChartNumber = new Intl.NumberFormat('id-ID');
    const dashboardCurrency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
    const dashboardCenterTotal = {
        id: 'dashboardCenterTotal',
        afterDraw(chart) {
            if (chart.config.type !== 'doughnut') {
                return;
            }

            const { ctx, chartArea, data } = chart;
            const total = data.datasets[0].data.reduce((sum, value) => sum + Number(value), 0);
            const centerX = (chartArea.left + chartArea.right) / 2;
            const centerY = (chartArea.top + chartArea.bottom) / 2;

            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#25313d';
            ctx.font = '700 24px sans-serif';
            ctx.fillText(dashboardChartNumber.format(total), centerX, centerY - 8);
            ctx.fillStyle = '#697782';
            ctx.font = '12px sans-serif';
            ctx.fillText('total pengaduan', centerX, centerY + 14);
            ctx.restore();
        },
    };
    const dashboardCountLegend = {
        labels: {
            generateLabels(chart) {
                const labels = Chart.overrides[chart.config.type].plugins.legend.labels.generateLabels(chart);
                const isBudget = chart.canvas.id.includes('budget');
                const unit = chart.canvas.id.includes('roles') ? 'akun' : 'laporan';

                return labels.map((label) => ({
                    ...label,
                    text: isBudget
                        ? `${label.text}: ${dashboardCurrency.format(chart.data.datasets[0].data[label.index])}`
                        : `${label.text}: ${dashboardChartNumber.format(chart.data.datasets[0].data[label.index])} ${unit}`,
                }));
            },
        },
    };

    Object.entries(dashboardChartData).forEach(([chartKey, chart]) => {
        const canvas = document.getElementById(`${dashboardChartPrefix}-${chartKey.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`)}-chart`);

        if (!canvas) {
            return;
        }

        const baseOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label(context) {
                            const value = typeof context.parsed === 'number'
                                ? context.parsed
                                : context.parsed.y ?? context.parsed.x;

                            if (chartKey === 'budget') {
                                return `${context.label}: ${dashboardCurrency.format(value)}`;
                            }

                            const unit = chartKey === 'roles' ? 'akun' : 'laporan';

                            return `${context.label}: ${dashboardChartNumber.format(value)} ${unit}`;
                        },
                    },
                },
            },
        };
        let config;

        if (chartKey === 'monthly') {
            config = {
                type: 'line',
                data: {
                    labels: chart.labels,
                    datasets: [{
                        label: 'Jumlah laporan',
                        data: chart.values,
                        borderColor: '#247ba0',
                        backgroundColor: 'rgba(36, 123, 160, .14)',
                        fill: true,
                        tension: .25,
                    }],
                },
                options: {
                    ...baseOptions,
                    plugins: { ...baseOptions.plugins, legend: { display: false } },
                    scales: {
                        x: { title: { display: true, text: 'Bulan' } },
                        y: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Jumlah laporan' } },
                    },
                },
            };
        } else if (chartKey === 'budget') {
            config = {
                type: 'doughnut',
                data: {
                    labels: chart.labels,
                    datasets: [{ data: chart.values, backgroundColor: ['#247ba0', '#e2e8f0'], borderWidth: 0 }],
                },
                options: {
                    ...baseOptions,
                    plugins: {
                        ...baseOptions.plugins,
                        legend: { ...dashboardCountLegend, position: 'bottom' },
                    },
                },
            };
        } else if (chartKey === 'statuses' || chartKey === 'roles') {
            config = {
                type: chartKey === 'statuses' ? 'doughnut' : 'pie',
                data: {
                    labels: chart.labels,
                    datasets: [{ data: chart.values, backgroundColor: dashboardChartPalette }],
                },
                options: {
                    ...baseOptions,
                    plugins: {
                        ...baseOptions.plugins,
                        legend: { ...dashboardCountLegend, position: 'bottom' },
                    },
                },
                plugins: chartKey === 'statuses' ? [dashboardCenterTotal] : [],
            };
        } else {
            config = {
                type: 'bar',
                data: {
                    labels: chart.labels,
                    datasets: [{ label: 'Jumlah laporan', data: chart.values, backgroundColor: '#d99d00' }],
                },
                options: {
                    ...baseOptions,
                    indexAxis: 'y',
                    plugins: { ...baseOptions.plugins, legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Jumlah laporan' } },
                    },
                },
            };
        }

        new Chart(canvas, config);
    });
</script>
