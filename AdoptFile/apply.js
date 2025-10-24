'use strict';

// Pet Details Panel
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

if (petCards.length > 0) {
  petCards.forEach(card => {
    card.addEventListener('click', () => {
      if (detailsPanel && overlay) {
          detailsPanel.style.display = 'flex';
          overlay.style.display = 'block';
      }
      if (detailsImage) {
        detailsImage.src = card.dataset.image;
        detailsImage.alt = card.dataset.name;
      }
      if (detailsName) detailsName.textContent = card.dataset.name;
      if (detailsBreed) detailsBreed.textContent = card.dataset.breed;
      if (detailsGender) detailsGender.textContent = card.dataset.gender;
      if (detailsWeight) detailsWeight.textContent = card.dataset.weight;
      if (detailsAge) detailsAge.textContent = card.dataset.age;
      if (detailsLocation) detailsLocation.textContent = card.dataset.location;
      if (detailsIntake) detailsIntake.textContent = card.dataset.intake;
      if (detailsDescription) detailsDescription.textContent = card.dataset.description;
    });
  });
}

if (closeDetailsBtn && detailsPanel && overlay) {
  closeDetailsBtn.addEventListener('click', () => {
    detailsPanel.style.display = 'none';
    overlay.style.display = 'none';
  });
}

// Profile Menu and Logout 
const loggedUser = localStorage.getItem("loggedUser");
const loggedRole = localStorage.getItem("loggedRole");

if (typeof AOS !== 'undefined' && AOS.init) {
    AOS.init();
}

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
    if (dropdownBox.style.display === 'block' && !e.target.closest('.profile-menu')) {
      dropdownBox.style.display = 'none';
    }
  });
}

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
    
// Logout popup
if (logoutBtn) logoutBtn.addEventListener('click', () => {
  if (logoutPopup) logoutPopup.style.display = 'flex';
});

if (confirmLogout) confirmLogout.addEventListener('click', () => {
  window.location.href = "../loginFile/logout.php";
});

if (cancelLogout) cancelLogout.addEventListener('click', () => {
  if (logoutPopup) logoutPopup.style.display = 'none';
});

// Redirect based on role
function goToDashboard() {
  const userRole = "<?= $role ?? '' ?>";

  if (userRole === "admin") {
    window.location.href = "../AdminFile/admin.html";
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

// Adoption Form Submission Handling
const adoptionForm = document.getElementById('adoptionForm');
const thankYouMessage = document.getElementById('thankYouMessage');

if (adoptionForm && thankYouMessage) {
  adoptionForm.addEventListener('submit', (e) => {
    e.preventDefault(); 

    thankYouMessage.style.display = 'block';
    adoptionForm.style.display = 'none';
    
  });
}