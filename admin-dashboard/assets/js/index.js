document.addEventListener("DOMContentLoaded", function () {
  // Sidebar toggle
  const sidebar = document.getElementById("sidebar");
  const overlay = document.getElementById("sidebarOverlay");
  const toggleBtn = document.getElementById("sidebarCollapse");

  function openSidebar() {
    sidebar.classList.add("active");
    overlay.classList.add("active");
  }

  function closeSidebar() {
    sidebar.classList.remove("active");
    overlay.classList.remove("active");
  }

  toggleBtn.addEventListener("click", function () {
    if (sidebar.classList.contains("active")) {
      closeSidebar();
    } else {
      openSidebar();
    }
  });

  overlay.addEventListener("click", closeSidebar);

  // Ensure correct layout on resize
  function adjustLayout() {
    if (window.innerWidth >= 769) {
      sidebar.classList.remove("active");
      overlay.classList.remove("active");
      document.getElementById("header").style.left = "250px";
      document.getElementById("content").style.marginLeft = "250px";
    } else {
      document.getElementById("header").style.left = "0";
      document.getElementById("content").style.marginLeft = "0";
    }
  }

  window.addEventListener("resize", adjustLayout);
  adjustLayout();

  // Revenue chart
  const revenueCtx = document.getElementById("revenueChart").getContext("2d");
  const revenueChart = new Chart(revenueCtx, {
    type: "line",
    data: {
      labels: [
        "Jan",
        "Feb",
        "Mar",
        "Apr",
        "May",
        "Jun",
        "Jul",
        "Aug",
        "Sep",
        "Oct",
        "Nov",
        "Dec",
      ],
      datasets: [
        {
          label: "Revenue in $",
          data: [
            18500, 24200, 19800, 25500, 23000, 29500, 32100, 35600, 38400,
            42100, 44900, 48000,
          ],
          backgroundColor: "rgba(13, 110, 253, 0.1)",
          borderColor: "#0d6efd",
          borderWidth: 2,
          tension: 0.3,
          fill: true,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false,
        },
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: {
            drawBorder: false,
          },
        },
        x: {
          grid: {
            display: false,
          },
        },
      },
    },
  });

  // Traffic chart
  const trafficCtx = document.getElementById("trafficChart").getContext("2d");
  const trafficChart = new Chart(trafficCtx, {
    type: "doughnut",
    data: {
      labels: ["Direct", "Social", "Referral", "Organic"],
      datasets: [
        {
          data: [40, 25, 20, 15],
          backgroundColor: ["#0d6efd", "#6f42c1", "#fd7e14", "#20c997"],
          borderWidth: 0,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: "70%",
      plugins: {
        legend: {
          position: "bottom",
        },
      },
    },
  });

  // Fix header position on large screens
  if (window.innerWidth >= 769) {
    header.style.left = "250px";
  }

  // Handle window resize
  window.addEventListener("resize", function () {
    if (window.innerWidth >= 769) {
      sidebar.classList.remove("active");
      header.style.left = "250px";
      content.style.marginLeft = "250px";
    } else {
      header.style.left = "0";
      content.style.marginLeft = "0";
    }
  });
});
