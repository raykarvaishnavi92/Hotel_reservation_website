// app.js - Shared utility functions

function logout() {
  localStorage.removeItem('loggedInRole');
  localStorage.removeItem('loggedInUser');
  window.location.href = 'login.html';
}
