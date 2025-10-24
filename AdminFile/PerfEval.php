<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Volunteer Performance Evaluation</title>
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
      background-color: #f9f7f6;
      display: flex;
      flex-direction: column;
    }

    /* Main Content */
    .eval .main {
      margin-left: 240px;
      padding: 30px;
      padding-top: 90px;
      transition: margin-left 0.3s ease;        
      min-height: 100vh;
      background-color: #f9f7f6;
    }

    .eval .main.collapsed {
      margin-left: 0;
    }

    /* Performance Evaluation Section */
    #performanceEvaluation {
      max-width: 900px;
      margin: 0 auto 30px;
      background: white;
      padding: 20px;
      border-radius: 6px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      color: #2f2f2f;
      overflow-x: auto;
    }

    #performanceEvaluation h2,
    #performanceEvaluation h3 {
      color: #444;
    }

    label {
      font-weight: bold;
      margin: 12px 0 6px;
      display: block;
    }

    select, input[type="text"], input[type="date"], textarea {
      width: 100%;
      padding: 8px 10px;
      border: 1px solid #ccc;
      border-radius: 4px;
      box-sizing: border-box;
      font-size: 1rem;
      color: #2f2f2f;
    }

    textarea {
      min-height: 80px;
      resize: vertical;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
      background: white;
      min-width: 700px;
    }

    th, td {
      border: 1px solid #ddd;
      padding: 10px;
      text-align: center;
      vertical-align: middle;
      white-space: nowrap;
    }

    th {
      background-color: #cd8c5f;
      color: white;
      font-weight: 600;
    }

    td:first-child {
      text-align: left;
    }

    input[type="radio"] {
      cursor: pointer;
    }

    input[type="radio"]:focus + label {
      outline: 2px solid #cd8c5f;
      outline-offset: 2px;
    }

    .action-buttons {
      margin-top: 20px;
      display: flex;
      gap: 10px;
      justify-content: flex-end;
    }

    .action-buttons button {
      background-color: #cd8c5f;
      border: none;
      color: white;
      padding: 10px 16px;
      font-size: 1rem;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.2s ease;
    }

    .action-buttons button:hover {
      background-color: #b8734d;
    }

    #cancel {
      background-color: #6c757d;
    }

    #cancel:hover {
      background-color: #495057;
    }

    /* Horizontal star rating */
    .star-rating {
      display: flex;
      flex-direction: row-reverse;
      gap: 8px;
      justify-content: center;
      font-size: 1.5rem;
    }

    .star-rating input[type="radio"] {
      display: none;
    }

    .star-rating label {
      color: #ccc;
      cursor: pointer;
      transition: color 0.2s;
      user-select: none;
      line-height: 1;
    }

    .star-rating label:hover,
    .star-rating label:hover ~ label {
      color: #cd8c5f;
    }

    .star-rating input[type="radio"]:checked ~ label,
    .star-rating input[type="radio"]:checked + label {
      color: #cd8c5f;
    }

    /* Evaluation History Section */
    #evaluationHistory {
      max-width: 900px;
      margin: 0 auto 30px;
      background: white;
      padding: 20px;
      border-radius: 6px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      color: #2f2f2f;
      overflow-x: auto;
    }

    #evaluationHistory h2 {
      color: #444;
    }

    .view-details-btn {
      background-color: #cd8c5f;
      border: none;
      color: white;
      padding: 6px 10px;
      font-size: 0.9rem;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.2s ease;
    }

    .view-details-btn:hover {
      background-color: #b8734d;
    }
    /* Evaluation Modal Styles */
    #evaluationModal {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.6);
      justify-content: center;
      align-items: center;
      z-index: 9999;
    }

    #evaluationModal .modal-box {
      background: white;
      padding: 20px;
      border-radius: 8px;
      max-width: 600px;
      width: 90%;
      position: relative;
    }

    #evaluationModal .close-btn {
      position: absolute;
      top: 10px;
      right: 15px;
      font-size: 24px;
      cursor: pointer;
    }

    #modalContent ul {
      padding-left: 20px;
    }

    #modalContent li {
      margin-bottom: 8px;
    }
  </style>
</head>
<body>
<div class="eval">
  <main class="main" id="mainContent">
    <section id="performanceEvaluation" class="section">
      <form id="evaluationForm">
        <label for="volunteerName">Volunteer Name:</label>
        <select id="volunteerName" name="volunteerName" required>
          <option value="" disabled selected>Select Volunteer</option>
          <option value="Juan Dela Cruz">Juan Dela Cruz</option>
          <option value="Maria Santos">Maria Santos</option>
          <option value="Pedro Reyes">Pedro Reyes</option>
        </select>

        <label for="volunteerId">Volunteer ID:</label>
        <select id="volunteerId" name="volunteerId" required>
          <option value="" disabled selected>Select ID</option>
          <option value="V001">V001</option>
          <option value="V002">V002</option>
          <option value="V003">V003</option>
        </select>

        <label for="evaluationDate">Date of Evaluation:</label>
        <input type="date" id="evaluationDate" name="evaluationDate" required />

        <h3>Criteria Ratings</h3>
        <table>
          <thead>
            <tr>
              <th>Criteria</th>
              <th colspan="4">Rating (Stars)</th>
              <th>Notes (Optional)</th>
            </tr>
          </thead>
          <tbody>
            <!-- Punctuality -->
            <tr>
              <td>Punctuality</td>
              <td colspan="4">
                <div class="star-rating">
                  <input type="radio" id="punctuality_4" name="punctuality" value="4" required />
                  <label for="punctuality_4" title="4 stars">&#9733;</label>
                  <input type="radio" id="punctuality_3" name="punctuality" value="3" />
                  <label for="punctuality_3" title="3 stars">&#9733;</label>
                  <input type="radio" id="punctuality_2" name="punctuality" value="2" />
                  <label for="punctuality_2" title="2 stars">&#9733;</label>
                  <input type="radio" id="punctuality_1" name="punctuality" value="1" />
                  <label for="punctuality_1" title="1 star">&#9733;</label>
                </div>
              </td>
              <td><input type="text" name="punctuality_note" placeholder="Optional note..." /></td>
            </tr>

            <!-- Task Completion -->
            <tr>
              <td>Task Completion</td>
              <td colspan="4">
                <div class="star-rating">
                  <input type="radio" id="taskCompletion_4" name="taskCompletion" value="4" required />
                  <label for="taskCompletion_4" title="4 stars">&#9733;</label>
                  <input type="radio" id="taskCompletion_3" name="taskCompletion" value="3" />
                  <label for="taskCompletion_3" title="3 stars">&#9733;</label>
                  <input type="radio" id="taskCompletion_2" name="taskCompletion" value="2" />
                  <label for="taskCompletion_2" title="2 stars">&#9733;</label>
                  <input type="radio" id="taskCompletion_1" name="taskCompletion" value="1" />
                  <label for="taskCompletion_1" title="1 star">&#9733;</label>
                </div>
              </td>
              <td><input type="text" name="taskCompletion_note" placeholder="Optional note..." /></td>
            </tr>

            <!-- Communication -->
            <tr>
              <td>Communication</td>
              <td colspan="4">
                <div class="star-rating">
                  <input type="radio" id="communication_4" name="communication" value="4" required />
                  <label for="communication_4" title="4 stars">&#9733;</label>
                  <input type="radio" id="communication_3" name="communication" value="3" />
                  <label for="communication_3" title="3 stars">&#9733;</label>
                  <input type="radio" id="communication_2" name="communication" value="2" />
                  <label for="communication_2" title="2 stars">&#9733;</label>
                  <input type="radio" id="communication_1" name="communication" value="1" />
                  <label for="communication_1" title="1 star">&#9733;</label>
                </div>
              </td>
              <td><input type="text" name="communication_note" placeholder="Optional note..." /></td>
            </tr>

            <!-- Teamwork -->
            <tr>
              <td>Teamwork</td>
              <td colspan="4">
                <div class="star-rating">
                  <input type="radio" id="teamwork_4" name="teamwork" value="4" required />
                  <label for="teamwork_4" title="4 stars">&#9733;</label>
                  <input type="radio" id="teamwork_3" name="teamwork" value="3" />
                  <label for="teamwork_3" title="3 stars">&#9733;</label>
                  <input type="radio" id="teamwork_2" name="teamwork" value="2" />
                  <label for="teamwork_2" title="2 stars">&#9733;</label>
                  <input type="radio" id="teamwork_1" name="teamwork" value="1" />
                  <label for="teamwork_1" title="1 star">&#9733;</label>
                </div>
              </td>
              <td><input type="text" name="teamwork_note" placeholder="Optional note..." /></td>
            </tr>

            <!-- Attitude -->
            <tr>
              <td>Attitude</td>
              <td colspan="4">
                <div class="star-rating">
                  <input type="radio" id="attitude_4" name="attitude" value="4" required />
                  <label for="attitude_4" title="4 stars">&#9733;</label>
                  <input type="radio" id="attitude_3" name="attitude" value="3" />
                  <label for="attitude_3" title="3 stars">&#9733;</label>
                  <input type="radio" id="attitude_2" name="attitude" value="2" />
                  <label for="attitude_2" title="2 stars">&#9733;</label>
                  <input type="radio" id="attitude_1" name="attitude" value="1" />
                  <label for="attitude_1" title="1 star">&#9733;</label>
                </div>
              </td>
              <td><input type="text" name="attitude_note" placeholder="Optional note..." /></td>
            </tr>
          </tbody>
        </table>

        <label for="additionalComments">Additional Comments:</label>
        <textarea id="additionalComments" name="additionalComments" placeholder="Add any further comments here..."></textarea>

        <div class="action-buttons">
          <button type="button" id="cancel">Cancel</button>
          <button type="submit" id="submit">Submit</button>
        </div>
      </form>
    </section>

    <!-- Evaluation History Section -->
    <section id="evaluationHistory" class="section">
      <h2>Evaluation History</h2>
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Volunteer Name</th>
            <th>Volunteer ID</th>
            <th>Average Rating</th>
            <th>Details</th>
          </tr>
        </thead>
        <tbody id="historyTableBody">
          <tr>
            <td>2025-09-10</td>
            <td>Juan Dela Cruz</td>
            <td>V001</td>
            <td>3.6</td>
            <td><button class="view-details-btn" data-id="1">View</button></td>
          </tr>
          <tr>
            <td>2025-09-08</td>
            <td>Maria Santos</td>
            <td>V002</td>
            <td>4.0</td>
            <td><button class="view-details-btn" data-id="2">View</button></td>
          </tr>
          <tr>
            <td>2025-09-05</td>
            <td>Pedro Reyes</td>
            <td>V003</td>
            <td>3.8</td>
            <td><button class="view-details-btn" data-id="3">View</button></td>
          </tr>
        </tbody>
      </table>
    </section>
  </main>

    <!-- Evaluation Details Modal -->
    <div id="evaluationModal">
      <div class="modal-box">
        <span id="closeModal" class="close-btn">&times;</span>
        <h2>Evaluation Details</h2>
        <div id="modalContent">
          <!-- Dynamic content goes here -->
        </div>
      </div>
    </div>
  </div>

  <script>
    // Sync volunteer name and ID select fields
    const volunteerNameSelect = document.getElementById('volunteerName');
    const volunteerIdSelect = document.getElementById('volunteerId');

    function syncVolunteerFields(changedSelect) {
      if (changedSelect === volunteerNameSelect) {
        // Update volunteerId based on volunteerName
        const selectedName = volunteerNameSelect.value;
        const idMap = {
          "Juan Dela Cruz": "V001",
          "Maria Santos": "V002",
          "Pedro Reyes": "V003"
        };
        volunteerIdSelect.value = idMap[selectedName] || "";
      } else if (changedSelect === volunteerIdSelect) {
        // Update volunteerName based on volunteerId
        const selectedId = volunteerIdSelect.value;
        const nameMap = {
          "V001": "Juan Dela Cruz",
          "V002": "Maria Santos",
          "V003": "Pedro Reyes"
        };
        volunteerNameSelect.value = nameMap[selectedId] || "";
      }
    }

    volunteerNameSelect.addEventListener('change', () => syncVolunteerFields(volunteerNameSelect));
    volunteerIdSelect.addEventListener('change', () => syncVolunteerFields(volunteerIdSelect));

    // Cancel button resets form
    const cancelBtn = document.getElementById('cancel');
    const evaluationForm = document.getElementById('evaluationForm');
    cancelBtn.addEventListener('click', () => {
      evaluationForm.reset();
    });


const evaluationData = {
  1: {
    name: "Juan Dela Cruz",
    id: "V001",
    date: "2025-09-10",
    ratings: {
      punctuality: 4,
      taskCompletion: 3,
      communication: 4,
      teamwork: 3,
      attitude: 4
    },
    notes: {
      punctuality: "On time",
      taskCompletion: "Missed one task",
      communication: "Good",
      teamwork: "Decent",
      attitude: "Positive"
    },
    comments: "Overall good"
  },
  2: {
    name: "Maria Santos",
    id: "V002",
    date: "2025-09-08",
    ratings: {
      punctuality: 4,
      taskCompletion: 4,
      communication: 4,
      teamwork: 4,
      attitude: 4
    },
    notes: {
      punctuality: "",
      taskCompletion: "",
      communication: "",
      teamwork: "",
      attitude: ""
    },
    comments: "Excellent performance"
  },
  3: {
    name: "Pedro Reyes",
    id: "V003",
    date: "2025-09-05",
    ratings: {
      punctuality: 3,
      taskCompletion: 4,
      communication: 4,
      teamwork: 3,
      attitude: 4
    },
    notes: {
      punctuality: "A bit late once",
      taskCompletion: "Very responsible",
      communication: "Communicates well",
      teamwork: "Needs improvement",
      attitude: "Good"
    },
    comments: "Great potential"
  }
};

let nextId = 4; // For new entries

// View button click handler
document.addEventListener('click', function(e) {
  if (e.target.classList.contains('view-details-btn')) {
    const id = e.target.getAttribute('data-id');
    const data = evaluationData[id];

    if (data) {
      const modal = document.getElementById('evaluationModal');
      const modalContent = document.getElementById('modalContent');
      
      modalContent.innerHTML = `
        <p><strong>Name:</strong> ${data.name}</p>
        <p><strong>ID:</strong> ${data.id}</p>
        <p><strong>Date:</strong> ${data.date}</p>
        <h4>Ratings:</h4>
        <ul>
          <li><strong>Punctuality:</strong> ${data.ratings.punctuality} ⭐ - ${data.notes.punctuality || 'No notes'}</li>
          <li><strong>Task Completion:</strong> ${data.ratings.taskCompletion} ⭐ - ${data.notes.taskCompletion || 'No notes'}</li>
          <li><strong>Communication:</strong> ${data.ratings.communication} ⭐ - ${data.notes.communication || 'No notes'}</li>
          <li><strong>Teamwork:</strong> ${data.ratings.teamwork} ⭐ - ${data.notes.teamwork || 'No notes'}</li>
          <li><strong>Attitude:</strong> ${data.ratings.attitude} ⭐ - ${data.notes.attitude || 'No notes'}</li>
        </ul>
        <p><strong>Additional Comments:</strong> ${data.comments || 'None'}</p>
      `;

      modal.style.display = 'flex';
    } else {
      alert('Evaluation details not found.');
    }
  }
});

document.getElementById('closeModal').addEventListener('click', () => {
  document.getElementById('evaluationModal').style.display = 'none';
});

document.getElementById('evaluationModal').addEventListener('click', (e) => {
  if (e.target.id === 'evaluationModal') {
    e.target.style.display = 'none';
  }
});


evaluationForm.addEventListener('submit', (e) => {
  e.preventDefault();


  const volunteerName = volunteerNameSelect.value;
  const volunteerId = volunteerIdSelect.value;
  const evaluationDate = document.getElementById('evaluationDate').value;

  // Ratings and notes
  const criteria = ['punctuality', 'taskCompletion', 'communication', 'teamwork', 'attitude'];
  const ratings = {};
  const notes = {};

  for (const c of criteria) {
    const ratingInput = document.querySelector(`input[name="${c}"]:checked`);
    ratings[c] = ratingInput ? parseInt(ratingInput.value) : 0;

    const noteInput = evaluationForm.querySelector(`input[name="${c}_note"]`);
    notes[c] = noteInput ? noteInput.value.trim() : "";
  }

  // Calculate average rating
  const averageRating = (Object.values(ratings).reduce((a,b) => a + b, 0) / criteria.length).toFixed(2);

  // Additional comments
  const additionalComments = document.getElementById('additionalComments').value.trim();

  // Add new evaluation to data object
  evaluationData[nextId] = {
    name: volunteerName,
    id: volunteerId,
    date: evaluationDate,
    ratings,
    notes,
    comments: additionalComments
  };

  // Add new row to evaluation history table
  const tbody = document.getElementById('historyTableBody');
  const newRow = document.createElement('tr');

  newRow.innerHTML = `
    <td>${evaluationDate}</td>
    <td>${volunteerName}</td>
    <td>${volunteerId}</td>
    <td>${averageRating}</td>
    <td><button class="view-details-btn" data-id="${nextId}">View</button></td>
  `;

  tbody.prepend(newRow);

  nextId++;

  evaluationForm.reset();
  volunteerNameSelect.value = "";
  volunteerIdSelect.value = "";

  alert('Evaluation submitted and added to history.');
});

  </script>
</body>
</html>
