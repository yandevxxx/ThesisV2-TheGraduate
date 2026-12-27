$(function () {
  const dashboardData = document.getElementById("dosenDashboardData");
  const pieCanvas = document.getElementById("myPieChart");
  const barCanvas = document.getElementById("myBarChart");

  if (!dashboardData || !pieCanvas || !barCanvas) {
    return;
  }

  const dataSempro = Number(dashboardData.dataset.sempro);
  const dataPrasidang = Number(dashboardData.dataset.prasidang);
  const dataSidang = Number(dashboardData.dataset.sidang);

  Chart.register(ChartDataLabels);
  Chart.defaults.font.family =
    'Nunito, -apple-system, system-ui, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
  Chart.defaults.color = "#858796";

  new Chart(pieCanvas, {
    type: "doughnut",
    data: {
      labels: ["Seminar Proposal", "Seminar Prasidang", "Sidang Skripsi"],
      datasets: [
        {
          data: [dataSempro, dataPrasidang, dataSidang],
          backgroundColor: ["#36b9cc", "#f6c23e", "#1cc88a"],
          hoverBackgroundColor: ["#2c9faf", "#dda20a", "#17a673"],
          hoverBorderColor: "rgba(234, 236, 244, 1)",
        },
      ],
    },
    options: {
      maintainAspectRatio: false,
      layout: { padding: 20 },
      plugins: {
        datalabels: {
          color: "#fff",
          textStrokeColor: "#000",
          textStrokeWidth: 2,
          font: { weight: "bold", size: 14 },
          formatter: (value, context) => {
            const total = context.chart.data.datasets[0].data.reduce(
              (sum, data) => sum + data,
              0
            );
            return value === 0 || total === 0
              ? null
              : `${((value * 100) / total).toFixed(1)}%`;
          },
        },
        tooltip: {
          backgroundColor: "rgb(255,255,255)",
          bodyColor: "#858796",
          borderColor: "#dddfeb",
          borderWidth: 1,
          xPadding: 15,
          yPadding: 15,
          displayColors: true,
          caretPadding: 10,
        },
        legend: { display: false },
      },
      cutout: "65%",
    },
  });

  new Chart(barCanvas, {
    type: "bar",
    data: {
      labels: ["Seminar Proposal", "Seminar Prasidang", "Sidang Skripsi"],
      datasets: [
        {
          label: "Jumlah Mahasiswa",
          backgroundColor: "#4e73df",
          hoverBackgroundColor: "#2e59d9",
          borderColor: "#4e73df",
          data: [dataSempro, dataPrasidang, dataSidang],
        },
      ],
    },
    options: {
      maintainAspectRatio: false,
      layout: {
        padding: { left: 10, right: 25, top: 25, bottom: 0 },
      },
      scales: {
        x: {
          grid: { display: false, drawBorder: false },
          ticks: { maxTicksLimit: 6 },
        },
        y: {
          ticks: {
            maxTicksLimit: 5,
            padding: 10,
            callback: (value) => value,
          },
          grid: {
            color: "rgb(234, 236, 244)",
            drawBorder: false,
            borderDash: [2],
          },
        },
      },
      plugins: {
        datalabels: {
          anchor: "end",
          align: "top",
          color: "#4e73df",
          font: { weight: "bold" },
          formatter: (value) => (value > 0 ? value : ""),
        },
        legend: { display: false },
        tooltip: {
          backgroundColor: "rgb(255,255,255)",
          bodyColor: "#858796",
          borderColor: "#dddfeb",
          borderWidth: 1,
          xPadding: 15,
          yPadding: 15,
          displayColors: false,
          caretPadding: 10,
        },
      },
    },
  });
});
