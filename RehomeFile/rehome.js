// Function to handle navigation from the 'How to help' selector
function navigateToPage(value) {
    if (value) {
        window.location.href = value;
    }
}

// Get elements for profile and logout handling
const profileIcon = document.getElementById('profileIcon');
const dropdownBox = document.getElementById('dropdownBox');
const logoutBtn = document.getElementById('logoutBtn');
const logoutPopup = document.getElementById('logoutPopup');
const cancelLogout = document.getElementById('cancelLogout');

// Logic for profile dropdown and logout popup
if (profileIcon) {
  profileIcon.addEventListener('click', (e) => {
    e.stopPropagation();
    dropdownBox.style.display = dropdownBox.style.display === 'block' ? 'none' : 'block';
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.profile-menu')) {
      dropdownBox.style.display = 'none';
    }
  });

  logoutBtn.addEventListener('click', () => {
    dropdownBox.style.display = 'none';
    logoutPopup.style.display = 'flex';
  });

  cancelLogout.addEventListener('click', () => {
    logoutPopup.style.display = 'none';
  });

  // Handle 'Yes' confirmation for logout
  const confirmLogout = document.getElementById('confirmLogout');
  if (confirmLogout) {
      confirmLogout.addEventListener('click', () => {
          // Create a form element to submit the POST request for logout
          const form = document.createElement('form');
          form.method = 'POST';
          // This ensures the logout logic in Rehome.php is triggered
          form.action = ''; 
          
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'logout';
          input.value = 'true';
          
          form.appendChild(input);
          document.body.appendChild(form);
          form.submit();
      });
  }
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
    
// CODE PARA SA FORM SUBMISSION AT THANK YOU MESSAGE

// CODE PARA SA FORM SUBMISSION AT THANK YOU MESSAGE

// Tanggalin ang event listener. Hayaan ang form na mag-submit nang normal.
// Ang PHP na sa Rehome.php ang magha-handle ng database insert at thank you message display.

/* const adoptionForm = document.getElementById('adoptionForm');
const thankYouMessage = document.getElementById('thankYouMessage');

if (adoptionForm && thankYouMessage) {
    adoptionForm.addEventListener('submit', function(e) {
        // HINDI NA NATIN KAILANGAN ITO KUNG GAGAMITIN ANG PHP REDIRECT
    });
} */

// Kung gusto mo pa ring gamitin ang JS para sa thank you, kailangan mong gumamit ng AJAX.
// Ngunit kung babaguhin mo ang PHP logic (tingnan sa baba), hindi mo na kailangan ang JS block na ito.