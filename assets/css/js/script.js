// Example implementation
let checkInTime = null;


function checkIn() {
    fetch('/dashboard/employee/attendance.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ action: 'checkin' })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Checked in at ' + data.checkInTime);
        } else {
            alert('Check-in failed: ' + data.message);
        }
    });
}

function checkOut() {
    fetch('/dashboard/employee/attendance.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ action: 'checkout' })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Checked out at ' + data.checkOutTime + '\nHours worked: ' + data.hoursWorked);
        } else {
            alert('Check-out failed: ' + data.message);
        }
    });
}