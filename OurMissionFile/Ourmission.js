    AOS.init();

    const profileIcon = document.getElementById('profileIcon');
    const dropdownBox = document.getElementById('dropdownBox');
    const logoutBtn = document.getElementById('logoutBtn');
    const logoutPopup = document.getElementById('logoutPopup');
    const confirmLogout = document.getElementById('confirmLogout');
    const cancelLogout = document.getElementById('cancelLogout');

    // Toggle dropdown
    if (profileIcon && dropdownBox) {
      profileIcon.addEventListener('click', (e) => {
        e.stopPropagation();
        dropdownBox.style.display = dropdownBox.style.display === 'block' ? 'none' : 'block';
      });
      document.addEventListener('click', (e) => {
        if (!e.target.closest('.profile-menu')) dropdownBox.style.display = 'none';
      });
    }

    // Logout popup
    if (logoutBtn) logoutBtn.addEventListener('click', () => logoutPopup.style.display = 'flex');
    if (confirmLogout) confirmLogout.addEventListener('click', () => window.location.href = "../loginFile/logout.php");
    if (cancelLogout) cancelLogout.addEventListener('click', () => logoutPopup.style.display = 'none');

    /// Redirect based on role
    function goToDashboard() {
      const userRole = "<?= $role ?>";

      if (userRole === "admin") {
        window.location.href = "../AdminFile/admin.php";
      } else if (userRole === "volunteer") {
        window.location.href = "../VolunteerDashboard/volunteer_dashboard.php";
      } else {
        // If not logged in, go to homepage
        window.location.href = "../HomeFile/Homepage.php";
      }
    }

    // For "How to help" dropdown
    function navigateToPage(value) {
      if (value) window.location.href = value;
    }