const petCards = document.querySelectorAll('.pet-card');
const detailsPanel = document.getElementById('detailsPanel');
const closeDetailsBtn = document.getElementById('closeDetails');
const overlay = document.getElementById('overlay');
const detailsImage = document.getElementById('detailsImage');
const detailsName = document.getElementById('detailsName');
const detailsBreed = document.getElementById('detailsBreed');
const detailsGender = document.getElementById('detailsGender');
const detailsWeight = document.getElementById('detailsWeight'); 
const detailsAge = document.getElementById('detailsAge');
const detailsLocation = document.getElementById('detailsLocation');
const detailsIntake = document.getElementById('detailsIntake');
const detailsDescription = document.getElementById('detailsDescription');
const adoptionStatusContainer = document.getElementById('adoptionStatusContainer'); 

petCards.forEach(card => {
  card.addEventListener('click', () => {
    detailsPanel.style.display = 'flex';
    overlay.style.display = 'block';

    detailsImage.src = card.dataset.image;
    detailsImage.alt = card.dataset.name;
    detailsName.textContent = card.dataset.name;
    detailsBreed.textContent = card.dataset.breed;
    detailsGender.textContent = card.dataset.gender;
    detailsAge.textContent = card.dataset.age;
    detailsLocation.textContent = card.dataset.location;
    detailsIntake.textContent = card.dataset.intake;
    detailsDescription.textContent = card.dataset.description;

    const isAdoptable = card.dataset.adoptable === 'yes';
    
    if (isAdoptable) {
      adoptionStatusContainer.innerHTML = '<a href="apply.php" class="apply-btn">Apply to Adopt</a>';
    } else {
      adoptionStatusContainer.innerHTML = '<p style="color: #cd8c5f; font-weight: bold; margin-top: 40px; text-align: left;">This pet is currently not available for adoption.</p>';
    }
  });
});

// CLose button functionality
closeDetailsBtn.addEventListener('click', () => {
  detailsPanel.style.display = 'none';
  overlay.style.display = 'none';
});

// Redirect based on role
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

// --- LOGOUT POPUP ---
const profileIcon = document.getElementById('profileIcon');
const dropdownBox = document.getElementById('dropdownBox');
const logoutBtn = document.getElementById('logoutBtn');
const logoutPopup = document.getElementById('logoutPopup');
const confirmLogout = document.getElementById('confirmLogout');
const cancelLogout = document.getElementById('cancelLogout');

if (profileIcon && dropdownBox) {
  profileIcon.addEventListener('click', (e) => {
    e.stopPropagation();
    dropdownBox.style.display = dropdownBox.style.display === 'block' ? 'none' : 'block';
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.profile-menu')) dropdownBox.style.display = 'none';
  });
}

if (logoutBtn) logoutBtn.addEventListener('click', () => logoutPopup.style.display = 'flex');
if (confirmLogout) confirmLogout.addEventListener('click', () => window.location.href = "../loginFile/logout.php");
if (cancelLogout) cancelLogout.addEventListener('click', () => logoutPopup.style.display = 'none');