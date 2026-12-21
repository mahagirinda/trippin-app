/**
 * Modul Chart.js untuk Dashboard Analitik Admin Trippin.
 */
import Chart from "chart.js/auto";

const CATEGORY_COLORS = [
    "#0ea5e9", // Pantai - sky
    "#10b981", // Gunung - emerald
    "#8b5cf6", // Budaya - violet
    "#f59e0b", // Kuliner - amber
    "#64748b", // Lainnya - slate
];

const GROWTH_SERIES_META = [
    {
        key: "users",
        label: "Pengguna",
        color: "#6366f1",
        bg: "rgba(99, 102, 241, 0.12)",
    },
    {
        key: "destinations",
        label: "Destinasi",
        color: "#10b981",
        bg: "rgba(16, 185, 129, 0.12)",
    },
    {
        key: "itineraries",
        label: "Itinerary",
        color: "#0ea5e9",
        bg: "rgba(14, 165, 233, 0.12)",
    },
    {
        key: "reviews",
        label: "Ulasan",
        color: "#f59e0b",
        bg: "rgba(245, 158, 11, 0.12)",
    },
];

export function initAdminAnalytics() {
    const section = document.getElementById("analyticsSection");
    if (!section) {
        return;
    }

    const endpoint = section.dataset.endpoint;
    if (!endpoint) {
        return;
    }

    function getThemeTokens() {
        const isDark = document.documentElement.classList.contains("dark");
        return {
            isDark,
            textColor: isDark ? "#cbd5e1" : "#64748b",
            gridColor: isDark
                ? "rgba(148, 163, 184, 0.16)"
                : "rgba(148, 163, 184, 0.2)",
            surfaceColor: isDark ? "#1e293b" : "#ffffff",
        };
    }

    function applyChartThemeDefaults() {
        const { textColor } = getThemeTokens();
        Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
        Chart.defaults.color = textColor;
    }

    applyChartThemeDefaults();

    const categoryCanvas = document.getElementById("chartCategoryDistribution");
    const satisfactionCanvas = document.getElementById(
        "chartSatisfactionRating",
    );
    const growthCanvas = document.getElementById("chartDataGrowth");

    const monthsSelect = document.getElementById("analyticsMonthsFilter");
    const loadingBadge = document.getElementById("analyticsLoadingBadge");
    const errorBanner = document.getElementById("analyticsErrorBanner");

    const ratingBadge = document.getElementById("analyticsOverallRating");
    const reviewCountLabel = document.getElementById("analyticsReviewCount");
    const totalDestLabel = document.getElementById(
        "analyticsTotalDestinations",
    );

    const ratingModeButtons = section.querySelectorAll("[data-rating-mode]");
    const growthModeButtons = section.querySelectorAll("[data-growth-mode]");

    let latestPayload = null;
    let ratingMode = "category"; // 'category' | 'stars'
    let growthMode = "monthly"; // 'monthly' | 'cumulative'

    let categoryChart = null;
    let satisfactionChart = null;
    let growthChart = null;

    function setLoading(isLoading) {
        if (!loadingBadge) return;
        loadingBadge.classList.toggle("hidden", !isLoading);
    }

    function showError(message) {
        if (!errorBanner) return;
        errorBanner.textContent = message;
        errorBanner.classList.toggle("hidden", !message);
    }

    function updateToggleStyles(buttons, activeValue, dataAttr) {
        buttons.forEach((btn) => {
            const isActive = btn.dataset[dataAttr] === activeValue;
            btn.classList.toggle("bg-slate-900", isActive);
            btn.classList.toggle("dark:bg-emerald-600", isActive);
            btn.classList.toggle("text-white", isActive);
            btn.classList.toggle("bg-slate-100", !isActive);
            btn.classList.toggle("dark:bg-slate-700", !isActive);
            btn.classList.toggle("text-slate-600", !isActive);
            btn.classList.toggle("dark:text-slate-300", !isActive);
        });
    }

    function renderCategoryChart(dist) {
        if (!categoryCanvas || !dist) return;
        if (categoryChart) {
            categoryChart.destroy();
        }

        const total = dist.total ?? 0;
        if (totalDestLabel) {
            totalDestLabel.textContent = `${total} destinasi`;
        }

        const { surfaceColor } = getThemeTokens();

        categoryChart = new Chart(categoryCanvas, {
            type: "doughnut",
            data: {
                labels: dist.labels,
                datasets: [
                    {
                        label: "Jumlah Destinasi",
                        data: dist.data,
                        backgroundColor: CATEGORY_COLORS,
                        borderColor: surfaceColor,
                        borderWidth: 3,
                        hoverOffset: 8,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "62%",
                plugins: {
                    legend: {
                        position: "bottom",
                        labels: {
                            usePointStyle: true,
                            pointStyle: "circle",
                            padding: 14,
                            font: { size: 11, weight: "600" },
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const value = ctx.raw ?? 0;
                                const pct =
                                    total > 0
                                        ? ((value / total) * 100).toFixed(1)
                                        : "0.0";
                                return ` ${ctx.label}: ${value} destinasi (${pct}%)`;
                            },
                        },
                    },
                },
            },
        });
    }

    function renderSatisfactionChart(ratingData) {
        if (!satisfactionCanvas || !ratingData) return;
        if (satisfactionChart) {
            satisfactionChart.destroy();
        }

        if (ratingBadge) {
            const avg = Number(ratingData.overall_average ?? 0).toFixed(1);
            ratingBadge.textContent = `★ ${avg} / 5.0`;
        }
        if (reviewCountLabel) {
            reviewCountLabel.textContent = `${ratingData.total_reviews ?? 0} ulasan`;
        }

        const isCategoryMode = ratingMode === "category";
        const datasetConfig = isCategoryMode
            ? {
                  labels: ratingData.per_category.labels,
                  values: ratingData.per_category.averages,
                  counts: ratingData.per_category.counts,
                  colors: CATEGORY_COLORS,
                  label: "Rata-rata Rating",
              }
            : {
                  labels: ratingData.star_distribution.labels,
                  values: ratingData.star_distribution.counts,
                  counts: ratingData.star_distribution.counts,
                  colors: [
                      "#ef4444",
                      "#f97316",
                      "#f59e0b",
                      "#84cc16",
                      "#10b981",
                  ],
                  label: "Jumlah Ulasan",
              };

        satisfactionChart = new Chart(satisfactionCanvas, {
            type: "bar",
            data: {
                labels: datasetConfig.labels,
                datasets: [
                    {
                        label: datasetConfig.label,
                        data: datasetConfig.values,
                        backgroundColor: datasetConfig.colors,
                        borderRadius: 10,
                        maxBarThickness: 46,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                if (isCategoryMode) {
                                    const count =
                                        datasetConfig.counts[ctx.dataIndex] ??
                                        0;
                                    if (count === 0) {
                                        return " Belum ada ulasan";
                                    }
                                    return ` Rata-rata: ${Number(ctx.raw).toFixed(2)} / 5 (${count} ulasan)`;
                                }
                                return ` Jumlah: ${ctx.raw} ulasan`;
                            },
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: isCategoryMode ? 5 : undefined,
                        ticks: {
                            stepSize: isCategoryMode ? 1 : undefined,
                            precision: isCategoryMode ? 1 : 0,
                        },
                        grid: { color: getThemeTokens().gridColor },
                    },
                    x: {
                        grid: { display: false },
                    },
                },
            },
        });
    }

    function renderGrowthChart(growth) {
        if (!growthCanvas || !growth) return;
        if (growthChart) {
            growthChart.destroy();
        }

        const { surfaceColor, gridColor } = getThemeTokens();
        const seriesSource =
            growthMode === "cumulative" ? growth.cumulative : growth.monthly;

        growthChart = new Chart(growthCanvas, {
            type: "line",
            data: {
                labels: growth.labels,
                datasets: GROWTH_SERIES_META.map((meta) => ({
                    label: meta.label,
                    data: seriesSource[meta.key] ?? [],
                    borderColor: meta.color,
                    backgroundColor: meta.bg,
                    fill: growthMode === "monthly",
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointRadius: 3.5,
                    pointHoverRadius: 6,
                    pointBackgroundColor: surfaceColor,
                    pointBorderColor: meta.color,
                    pointBorderWidth: 2,
                })),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: "index", intersect: false },
                plugins: {
                    legend: {
                        position: "bottom",
                        labels: {
                            usePointStyle: true,
                            pointStyle: "circle",
                            padding: 16,
                            font: { size: 11, weight: "600" },
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: gridColor },
                    },
                    x: {
                        grid: { display: false },
                    },
                },
            },
        });
    }

    async function loadAnalytics(months = 6) {
        setLoading(true);
        showError("");

        try {
            const url = new URL(endpoint, window.location.origin);
            url.searchParams.set("months", String(months));

            const response = await fetch(url.toString(), {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const contentType = response.headers.get("content-type") || "";
            if (!contentType.includes("application/json")) {
                throw new Error("Respons server bukan JSON.");
            }

            latestPayload = await response.json();
            renderCategoryChart(latestPayload.category_distribution);
            renderSatisfactionChart(latestPayload.satisfaction_rating);
            renderGrowthChart(latestPayload.data_growth);
        } catch (err) {
            console.error("Gagal memuat data analitik:", err);
            showError(
                "Gagal memuat data grafik analitik. Silakan refresh halaman atau cek koneksi server.",
            );
        } finally {
            setLoading(false);
        }
    }

    if (monthsSelect) {
        monthsSelect.addEventListener("change", () => {
            loadAnalytics(Number(monthsSelect.value) || 6);
        });
    }

    ratingModeButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            ratingMode = btn.dataset.ratingMode;
            updateToggleStyles(ratingModeButtons, ratingMode, "ratingMode");
            if (latestPayload) {
                renderSatisfactionChart(latestPayload.satisfaction_rating);
            }
        });
    });

    growthModeButtons.forEach((btn) => {
        btn.addEventListener("click", () => {
            growthMode = btn.dataset.growthMode;
            updateToggleStyles(growthModeButtons, growthMode, "growthMode");
            if (latestPayload) {
                renderGrowthChart(latestPayload.data_growth);
            }
        });
    });

    const themeObserver = new MutationObserver(() => {
        applyChartThemeDefaults();
        if (latestPayload) {
            renderCategoryChart(latestPayload.category_distribution);
            renderSatisfactionChart(latestPayload.satisfaction_rating);
            renderGrowthChart(latestPayload.data_growth);
        }
    });
    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ["class"],
    });

    updateToggleStyles(ratingModeButtons, ratingMode, "ratingMode");
    updateToggleStyles(growthModeButtons, growthMode, "growthMode");
    loadAnalytics(Number(monthsSelect?.value) || 6);
}
