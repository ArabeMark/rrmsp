document.addEventListener("DOMContentLoaded", function () {
    let currentRow = null;

    const sidebar = document.querySelector(".sidebar");
    sidebar.classList.add("collapsed");

    const homepage = document.querySelector(".hp");
    if (homepage) homepage.style.display = "block";
    document.querySelectorAll(".section").forEach(sec => sec.style.display = "none");

    // const firstSidebarItem = document.querySelector(".sidebar ul li");
    // if (firstSidebarItem) firstSidebarItem.classList.add("active");

    // Section navigation
    function showSection(event, sectionId) {
        if (homepage) homepage.style.display = "none";
        document.querySelectorAll(".section").forEach(sec => sec.style.display = "none");

        const section = document.getElementById(sectionId);
        if (section) section.style.display = "block";

        document.querySelectorAll(".sidebar ul li").forEach(li => li.classList.remove("active"));
        event.currentTarget.classList.add("active");
    }
    window.showSection = showSection;

    function showSection(event, sectionId) {
    if (event) {
        event.preventDefault(); // Pipigilan nito na mag-reload ang page
    }

    // 1. Itago ang lahat ng sections (kabilang ang Home Page at iba pang sections)
    const sections = document.querySelectorAll('#mainContent > div');
    sections.forEach(sec => {
        sec.style.display = 'none';
    });

    // 2. Ipakita ang napiling section (chp para sa Welcome Screen)
    const targetSection = document.getElementById(sectionId);
    if (targetSection) {
        targetSection.style.display = 'block';
    }

    // 3. Tanggalin ang 'active' state sa lahat ng sidebar links
    const sidebarItems = document.querySelectorAll('.sidebar ul li');
    sidebarItems.forEach(item => item.classList.remove('active'));

    // 4. Kapag nag-click sa ibang link (maliban sa Home), i-highlight ito.
    if (sectionId !== 'chp') {
        const activeItem = document.querySelector(`.sidebar ul li[onclick*="'${sectionId}'"]`);
        if (activeItem) {
            activeItem.classList.add('active');
        }
        
        // Kapag pumunta sa tab na may iframe, i-reload ang iframe
        if (targetSection.querySelector('iframe')) {
             const iframe = targetSection.querySelector('iframe');
             iframe.src = iframe.src; 
         }
    }
}

    // Toggle Sidebar
    function toggleSidebar() {
        const main = document.getElementById("mainContent");
        const navbar = document.querySelector(".navbar");

        sidebar.classList.toggle("collapsed");

        if (sidebar.classList.contains("collapsed")) {
            if (main) main.style.marginLeft = "70px";
            if (navbar) navbar.style.marginLeft = "70px";
            sidebar.classList.add("close");

            
            document.body.classList.remove("sidebar-open");

        } else {
            if (main) main.style.marginLeft = "250px";
            if (navbar) navbar.style.marginLeft = "200px";
            sidebar.classList.remove("close");

    
            document.body.classList.add("sidebar-open");
        }
    }
    window.toggleSidebar = toggleSidebar;

    
    //  FILTER & SORT FUNCTION
    const filterColumn = document.getElementById("filterColumn");
    const sortBy = document.getElementById("sortBy");
    const findBtn = document.getElementById("findBtn");
    const tbody = document.querySelector("table tbody");

    filterColumn.addEventListener("change", () => {
        sortBy.innerHTML = '<option value="" disabled selected>Sort by</option>';

        if (filterColumn.value === "role") {
           
            sortBy.innerHTML += `
              <option value="role-user">User</option>
              <option value="role-volunteer">Volunteer</option>
            `;
        } else if (["id", "name", "date"].includes(filterColumn.value)) {
    
            sortBy.innerHTML += `
              <option value="asc">Ascending</option>
              <option value="desc">Descending</option>
            `;
        }
    });

    // Find button click (apply sorting)
    findBtn.addEventListener("click", () => {
        const col = filterColumn.value;
        const sort = sortBy.value;
        const searchInput = document.getElementById("searchInput").value.toLowerCase();
        const rows = Array.from(tbody.rows);

        rows.forEach(row => {
            const rowText = row.innerText.toLowerCase();
            if (searchInput && !rowText.includes(searchInput)) {
                row.style.display = "none";
            } else {
                row.style.display = ""; 
            }
        });

        if (col && sort) {
            const visibleRows = rows.filter(r => r.style.display !== "none");

            visibleRows.sort((a, b) => {
                if (col === "role") {
                    const aRole = a.cells[3].innerText.trim();
                    const bRole = b.cells[3].innerText.trim();
                    if (sort === "role-user") return aRole === "User" && bRole !== "User" ? -1 : 1;
                    if (sort === "role-volunteer") return aRole === "Volunteer" && bRole !== "Volunteer" ? -1 : 1;
                }

                if (col === "id") {
                    return sort === "asc"
                        ? a.cells[0].innerText.localeCompare(b.cells[0].innerText)
                        : b.cells[0].innerText.localeCompare(a.cells[0].innerText);
                }

                if (col === "name") {
                    return sort === "asc"
                        ? a.cells[1].innerText.localeCompare(b.cells[1].innerText)
                        : b.cells[1].innerText.localeCompare(a.cells[1].innerText);
                }

                if (col === "date") {
                    const aDate = new Date(a.cells[4].innerText).getTime();
                    const bDate = new Date(b.cells[4].innerText).getTime();
                    return sort === "asc" ? aDate - bDate : bDate - aDate;
                }

                return 0;
            });

            visibleRows.forEach(r => tbody.appendChild(r));
        }
    });


    //  USER MODALS
    function editUser(button) {
        currentRow = button.closest("tr");
        let role = currentRow.cells[3].innerText.trim();

        if (role === "User") {
            document.getElementById("volunteerModal").style.display = "block";
        } else {
            document.getElementById("removeModal").style.display = "block";
        }
    }
    window.editUser = editUser;

    function confirmConversion() {
        if (currentRow) currentRow.cells[3].innerText = "Volunteer";
        closeModal();
    }
    window.confirmConversion = confirmConversion;

    function confirmRemoval() {
        if (currentRow) currentRow.cells[3].innerText = "User";
        closeModal();
    }
    window.confirmRemoval = confirmRemoval;

    function closeModal() {
        document.getElementById("volunteerModal").style.display = "none";
        document.getElementById("removeModal").style.display = "none";
    }
    window.closeModal = closeModal;

    // Edit button
    document.querySelectorAll(".edit-btn").forEach(btn => {
        btn.addEventListener("click", function () {
            editUser(this);
        });
    });



    // LOGOUT MODAL
    const logoutBtn = document.getElementById("logoutBtn");
    const logoutModal = document.getElementById("logoutModal");

    if (logoutBtn && logoutModal) {
        logoutBtn.addEventListener("click", () => {
            document.querySelectorAll(".sidebar ul li").forEach(li => li.classList.remove("active"));
            logoutBtn.classList.add("active");
            logoutModal.style.display = "block";
            logoutModal.setAttribute("aria-hidden", "false");
        });

        window.addEventListener("click", (e) => {
            if (e.target === logoutModal) {
                closeLogoutModal();
            }
        });
    }

    function closeLogoutModal() {
        logoutModal.style.display = "none";
        logoutModal.setAttribute("aria-hidden", "true");
        logoutBtn.classList.remove("active");
    }
    window.closeLogoutModal = closeLogoutModal;

    function confirmLogout() {
        window.location.href = "login.html";
    }
    window.confirmLogout = confirmLogout;
});
