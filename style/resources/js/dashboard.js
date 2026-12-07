import ApexCharts from "apexcharts";

let statisticsChart = null;
let targetChart = null;
let orderStatusChart = null;
const kpiSparkCharts = new Map();

const money = (value) =>
    `S/ ${Number(value ?? 0).toLocaleString("es-PE", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

window.formatMoney = money;

window.getIconSvg = (iconName, color) => {
    const icons = {
        "shopping-cart": `<svg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='${color}' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><circle cx='8' cy='21' r='1'/><circle cx='19' cy='21' r='1'/><path d='M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12'/></svg>`,
        clipboard: `<svg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='${color}' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><rect width='8' height='4' x='8' y='2' rx='1' ry='1'/><path d='M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2'/></svg>`,
        "check-badge": `<svg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='${color}' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><circle cx='12' cy='12' r='10'/><path d='m9 12 2 2 4-4'/></svg>`,
        "x-circle": `<svg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='${color}' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><circle cx='12' cy='12' r='10'/><path d='m15 9-6 6'/><path d='m9 9 6 6'/></svg>`,
        "user-group": `<svg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='${color}' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><path d='M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2'/><circle cx='9' cy='7' r='4'/><path d='M22 21v-2a4 4 0 0 0-3-3.87'/><path d='M16 3.13a4 4 0 0 1 0 7.75'/></svg>`,
    };
    return icons[iconName] || "";
};

function trendPositive(kpi) {
    const up = kpi.trend?.direction === "up";
    return kpi.invertTrend ? !up : up;
}
window.trendPositive = trendPositive;

window.dashboardKpis = (kpis) => ({
    kpis,
    init() {
        this.$nextTick(() => {
            kpis.forEach((kpi, idx) => {
                const el = document.getElementById(`kpi-spark-${idx}`);
                if (!el) return;
                const data = kpi.sparkline || [];
                const chart = new ApexCharts(el, {
                    chart: {
                        type: "area",
                        height: "100%",
                        width: "100%",
                        sparkline: { enabled: true },
                        fontFamily: "inherit",
                    },
                    series: [{ name: kpi.title, data: data }],
                    colors: [kpi.lineColor || "#7C3AED"],
                    stroke: { curve: "smooth", width: 2 },
                    fill: {
                        type: "gradient",
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.45,
                            opacityTo: 0.05,
                            stops: [0, 95, 100],
                        },
                    },
                    tooltip: {
                        y: {
                            formatter: (v) =>
                                kpi.isCount
                                    ? Number(v).toLocaleString()
                                    : money(v),
                        },
                        style: { zIndex: 9999 },
                    },
                });
                chart.render();
                kpiSparkCharts.set(idx, chart);
            });
        });
    },
    formatMoney: money,
    trendPositive,
});

window.dashboardStatistics = (statistics) => ({
    statistics,
    period: "week",
    open: false,
    periodOptions: [
        { key: "week", label: "Esta semana" },
        { key: "month", label: "Este mes" },
        { key: "year", label: "Este año" },
    ],
    get current() {
        return (
            this.statistics[this.period] ?? {
                labels: [],
                current: [],
                previous: [],
                hasData: false,
            }
        );
    },
    get hasData() {
        return this.current.hasData;
    },
    get currentLabels() {
        return {
            current:
                this.period === "week"
                    ? "Esta semana"
                    : this.period === "month"
                      ? "Este mes"
                      : "Este año",
            previous:
                this.period === "week"
                    ? "Semana anterior"
                    : this.period === "month"
                      ? "Mes anterior"
                      : "Año anterior",
        };
    },
    get currentDotColor() {
        return this.period === "week" ? "#10B981" : "#3B82F6";
    },
    get previousDotColor() {
        return this.period === "week" ? "#EF4444" : "#9CA3AF";
    },
    changePeriod(period) {
        this.period = period;
        this.open = false;
        window.dashboardCharts?.updateStatistics(
            this.current,
            this.currentLabels,
            this.currentDotColor,
            this.previousDotColor,
        );
    },
});

window.dashboardTarget = (periods) => ({
    periods,
    period: "day",
    open: false,
    periodOptions: [
        { key: "day", label: "Hoy" },
        { key: "week", label: "Esta semana" },
        { key: "month", label: "Este mes" },
        { key: "year", label: "Este año" },
    ],
    get current() {
        return this.periods[this.period] ?? { hasGoal: false, subtitle: "" };
    },
    changePeriod(period) {
        this.period = period;
        this.open = false;
        window.dashboardCharts?.updateTarget(this.current);
    },
    formatMoney: money,
});

window.dashboardOrderStatus = (data) => {
    const definitions = [
        ["preparing", "En preparación", "#F59E0B"],
        ["packed", "Empaquetado", "#3B82F6"],
        ["shipped", "Enviados", "#8B5CF6"],
        ["ready_for_pickup", "Listos para recojo", "#14B8A6"],
        ["delivered", "Entregados", "#10B981"],
        ["cancelled", "Cancelados", "#EF4444"],
    ];
    const total = Object.values(data).reduce(
        (sum, value) => sum + Number(value || 0),
        0,
    );
    return {
        total,
        items: definitions.map(([key, label, color]) => ({
            key,
            label,
            color,
            value: Number(data[key] || 0),
            percentage: total
                ? Math.round((Number(data[key] || 0) / total) * 100)
                : 0,
        })),
    };
};

function destroyCharts() {
    statisticsChart?.destroy();
    targetChart?.destroy();
    orderStatusChart?.destroy();
    kpiSparkCharts.forEach((c) => c.destroy());
    kpiSparkCharts.clear();
    statisticsChart = targetChart = orderStatusChart = null;
}

function createStatisticsChart(data, labels, colorCurrent, colorPrev) {
    const element = document.querySelector("#statisticsChart");
    if (!element || !data) return;
    // Renderiza siempre (aunque sea plano en cero) para no dejar el chart en estado muerto
    // El mensaje "sin datos" lo maneja Alpine como overlay informativo
    // Limpia renders previos para evitar charts duplicados en navegación SPA
    statisticsChart?.destroy();
    statisticsChart = null;
    element.innerHTML = "";
    statisticsChart = new ApexCharts(element, {
        chart: {
            type: "area",
            height: "100%",
            toolbar: { show: false },
            zoom: { enabled: false },
            fontFamily: "inherit",
        },
        series: [
            { name: labels.current, data: data.current ?? [] },
            { name: labels.previous, data: data.previous ?? [] },
        ],
        colors: [colorCurrent || "#10B981", colorPrev || "#EF4444"],
        stroke: { curve: "smooth", width: 2.5 },
        fill: {
            type: "gradient",
            gradient: { opacityFrom: 0.22, opacityTo: 0.02 },
        },
        markers: { size: 0, hover: { size: 5 } },
        dataLabels: { enabled: false },
        grid: { borderColor: "#E5E7EB", strokeDashArray: 4 },
        xaxis: {
            categories: data.labels ?? [],
            labels: { style: { colors: "#9CA3AF", fontSize: "11px" } },
            axisBorder: { show: false },
            axisTicks: { show: false },
        },
        yaxis: {
            labels: {
                formatter: money,
                style: { colors: "#9CA3AF", fontSize: "11px" },
            },
        },
        tooltip: {
            shared: true,
            intersect: false,
            y: { formatter: money },
            style: { zIndex: 9999 },
        },
        legend: { show: false },
    });
    statisticsChart.render();
}

function createTargetChart(period) {
    const element = document.querySelector("#incomeTargetChart");
    if (!element) return;
    const hasGoal = Number(period?.goal ?? 0) > 0;
    const progress = hasGoal ? Number(period?.progress ?? 0) : 0;
    if (!hasGoal) {
        targetChart?.destroy();
        targetChart = null;
        element.innerHTML = "";
        return;
    }
    targetChart?.destroy();
    targetChart = null;
    element.innerHTML = "";
    targetChart = new ApexCharts(element, {
        chart: {
            type: "radialBar",
            height: "100%",
            sparkline: { enabled: true },
            fontFamily: "inherit",
        },
        series: [progress],
        colors: ["#7C3AED"],
        plotOptions: {
            radialBar: {
                hollow: { size: "68%" },
                track: { background: "#E5E7EB" },
                dataLabels: { show: false },
            },
        },
        stroke: { lineCap: "round" },
    });
    targetChart.render();
}

function createOrderStatusChart(data) {
    const element = document.querySelector("#orderStatusChart");
    if (!element || !data) return;
    const series = [
        Number(data.preparing ?? 0),
        Number(data.packed ?? 0),
        Number(data.shipped ?? 0),
        Number(data.delivered ?? 0),
        Number(data.cancelled ?? 0),
    ];
    const total = series.reduce((a, b) => a + b, 0);
    if (total === 0) {
        orderStatusChart?.destroy();
        orderStatusChart = null;
        element.innerHTML = "";
        return;
    }
    orderStatusChart?.destroy();
    orderStatusChart = null;
    element.innerHTML = "";
    orderStatusChart = new ApexCharts(element, {
        chart: { type: "donut", height: "100%", fontFamily: "inherit" },
        series,
        labels: [
            "En preparación",
            "Empaquetado",
            "Enviados",
            "Entregados",
            "Cancelados",
        ],
        colors: ["#F59E0B", "#3B82F6", "#8B5CF6", "#10B981", "#EF4444"],
        stroke: { width: 4, colors: ["#FFFFFF"] },
        dataLabels: { enabled: false },
        legend: { show: false },
        states: {
            hover: { filter: { type: "none" } },
            active: { filter: { type: "none" } },
        },
        plotOptions: {
            pie: {
                expandOnClick: false,
                donut: {
                    size: "68%",
                    labels: {
                        show: false,
                    },
                },
            },
        },
        tooltip: { enabled: false },
    });
    orderStatusChart.render();
}

let dashboardInitializing = false;

function initDashboardCharts() {
    if (dashboardInitializing) return;
    dashboardInitializing = true;
    try {
        destroyCharts();
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                try {
                    initDashboardChartsInner();
                } finally {
                    dashboardInitializing = false;
                }
            });
        });
    } catch {
        dashboardInitializing = false;
    }
}

function initDashboardChartsInner() {
    const data = window.dashboardData ?? {};
    const statComp = document.querySelector("[x-data*='dashboardStatistics']");
    const firstPeriod =
        statComp && statComp.__x ? statComp.__x.$data.period : "week";
    const statLabels = (function () {
        return {
            current:
                firstPeriod === "week"
                    ? "Esta semana"
                    : firstPeriod === "month"
                      ? "Este mes"
                      : "Este año",
            previous:
                firstPeriod === "week"
                    ? "Semana anterior"
                    : firstPeriod === "month"
                      ? "Mes anterior"
                      : "Año anterior",
        };
    })();
    const colorCurrent = firstPeriod === "week" ? "#10B981" : "#3B82F6";
    const colorPrev = firstPeriod === "week" ? "#EF4444" : "#9CA3AF";
    createStatisticsChart(
        data.statistics?.[firstPeriod],
        statLabels,
        colorCurrent,
        colorPrev,
    );

    const targetComp = document.querySelector("[x-data*='dashboardTarget']");
    const targetPeriod =
        targetComp && targetComp.__x ? targetComp.__x.$data.period : "day";
    createTargetChart(data.targetPeriods?.[targetPeriod]);

    createOrderStatusChart(data.orderStatusData);

    window.dashboardCharts = {
        updateStatistics(chartData, labels, colorCurrent, colorPrev) {
            if (!statisticsChart) {
                createStatisticsChart(
                    chartData,
                    labels,
                    colorCurrent,
                    colorPrev,
                );
                return;
            }
            statisticsChart.updateOptions({
                colors: [colorCurrent, colorPrev],
                xaxis: { categories: chartData.labels ?? [] },
            });
            statisticsChart.updateSeries([
                { name: labels.current, data: chartData.current ?? [] },
                { name: labels.previous, data: chartData.previous ?? [] },
            ]);
        },
        updateTarget(period) {
            targetChart?.destroy();
            targetChart = null;
            createTargetChart(period);
        },
    };
}

document.addEventListener("DOMContentLoaded", initDashboardCharts);
window.addEventListener("spa-content-ready", initDashboardCharts);
