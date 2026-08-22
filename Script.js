/* =========================================================
   MODAL FUNCTIONS
========================================================= */
function openModal(hotelName) {
    document.getElementById('hotelName').value = hotelName || '';
    document.getElementById('reservation').style.display = 'flex';
}

function closeModal() {
    document.getElementById('reservation').style.display = 'none';
    document.getElementById('confirmation').innerHTML = '';
}

function openLoginModal() {
    document.getElementById('loginModal').style.display = 'flex';
}

function closeLoginModal() {
    document.getElementById('loginModal').style.display = 'none';
    document.getElementById('loginConfirmation').innerText = '';
}

function submitLogin(event) {
    event.preventDefault();
    window.location.href = 'auth/login.php';
}

// Close modals if the user clicks the dark background
window.onclick = function(event) {
    var resModal = document.getElementById('reservation');
    var logModal = document.getElementById('loginModal');

    if (event.target == resModal) {
        closeModal();
    }
    if (event.target == logModal) {
        closeLoginModal();
    }
}

/* =========================================================
   HOTEL SEARCH FUNCTIONALITY
========================================================= */
function searchHotels() {
    const location = document.getElementById('locationSearch').value;
    const checkinDate = document.getElementById('checkinDate').value;
    const checkoutDate = document.getElementById('checkoutDate').value;

    if (!location) {
        alert('Please select a location');
        return;
    }

    if (!checkinDate || !checkoutDate) {
        alert('Please select check-in and check-out dates');
        return;
    }

    const checkin = new Date(checkinDate);
    const checkout = new Date(checkoutDate);
    if (checkout <= checkin) {
        alert('Check-out date must be after check-in date');
        return;
    }

    // Store search in session
    sessionStorage.setItem('searchLocation', location);
    sessionStorage.setItem('searchCheckin', checkinDate);
    sessionStorage.setItem('searchCheckout', checkoutDate);

    document.getElementById('Hotels').scrollIntoView({ behavior: 'smooth' });
}

// Optional legacy search controls (kept null-safe for pages where these elements are absent)
const input = document.getElementById('searchInput');
const suggestions = document.getElementById('suggestions');
const clearBtn = document.getElementById('clearBtn');
const hotelsByCity = {};

function showHotels(city) {
    if (!suggestions || !input) {
        return;
    }

    suggestions.innerHTML = "";

    if (!hotelsByCity[city]) return;

    hotelsByCity[city].forEach(hotel => {
        const div = document.createElement("div");
        div.className = "suggestion-item";
        div.innerHTML = `&#127976; <strong>${hotel}</strong><br><small>${city}, Nepal</small>`;
        div.onclick = () => {
            input.value = hotel;
            suggestions.innerHTML = "";
        };
        suggestions.appendChild(div);
    });
}

if (clearBtn && input && suggestions) {
    clearBtn.onclick = () => {
        input.value = "";
        suggestions.innerHTML = "";
        clearBtn.style.display = "none";
    };
};

/* =========================================================
   DATE PICKER INITIALIZATION
========================================================= */
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    const checkinInput = document.getElementById('checkinDate');
    const checkoutInput = document.getElementById('checkoutDate');
    
    if (checkinInput) {
        checkinInput.setAttribute('min', today);
    }
    if (checkoutInput) {
        checkoutInput.setAttribute('min', today);
    }

    // Update checkout minimum when checkin changes
    if (checkinInput) {
        checkinInput.addEventListener('change', function() {
            const tomorrow = new Date(this.value);
            tomorrow.setDate(tomorrow.getDate() + 1);
            const tomorrowStr = tomorrow.toISOString().split('T')[0];
            if (checkoutInput) {
                checkoutInput.setAttribute('min', tomorrowStr);
            }
        });
    }
});

/* ================= HOTEL DATABASE ================= */
const hotels = {
    'Vingreli village resort': {
        id: 1,
        location: 'Dang, Nepal',
        rating: 4.5,
        reviews: 245,
        image: 'admin/images/vigreli.jpeg',
        description: 'Experience authentic village hospitality in our traditional resort set in the heart of Dang Valley.',
        facilities: ['Free Wi-Fi', 'Restaurant', 'Spa', 'Parking', 'Garden'],
        rooms: {
            'Standard': { price: 1500, capacity: 2, bedType: 'Single Bed', img: 'admin/images/Standard.jpeg' },
            'Deluxe': { price: 3000, capacity: 3, bedType: 'Double Bed', img: 'admin/images/Deluxe.jpeg' },
            'Suite': { price: 4500, capacity: 4, bedType: 'King Bed', img: 'admin/images/Suite.jpeg' }
        }
    },
    'Hotel Mala Inn': {
        id: 2,
        location: 'Kathmandu, Nepal',
        rating: 3.5,
        reviews: 189,
        image: 'admin/images/malaan.jpeg',
        description: 'Charming hotel in the heart of Kathmandu offering modern comfort with traditional touch.',
        facilities: ['Free Wi-Fi', 'Restaurant', 'Room Service', 'Parking', 'Tour Desk'],
        rooms: {
            'Standard': { price: 5000, capacity: 2, bedType: 'Single Bed', img: 'admin/images/Standard.jpeg' },
            'Deluxe': { price: 5500, capacity: 3, bedType: 'Double Bed', img: 'admin/images/Deluxe.jpeg' },
            'Suite': { price: 6500, capacity: 4, bedType: 'King Bed', img:'admin/images/Suite.jpeg' }
        }
    },
    'Aloft Hotel': {
        id: 3,
        location: 'Kathmandu, Nepal',
        rating: 4.0,
        reviews: 367,
        image: 'admin/images/Aloft.jpeg',
        description: 'Contemporary luxury hotel with world-class amenities in Kathmandu.',
        facilities: ['Free Wi-Fi', 'Swimming Pool', 'Gym', 'Multi-cuisine Restaurant', 'Parking'],
        rooms: {
            'Standard': { price: 15000, capacity: 2, bedType: 'Single Bed', img: 'admin/images/Standard.jpeg' },
            'Deluxe': { price: 18000, capacity: 3, bedType: 'Double Bed', img: 'admin/images/Deluxe.jpeg' },
            'Suite': { price: 25000, capacity: 4, bedType: 'King Bed', img: 'admin/images/Suite.jpeg' }
        }
    },
    'Pokhara Grande Hotel': {
        id: 4,
        location: 'Pokhara, Nepal',
        rating: 4.6,
        reviews: 412,
        image: 'admin/images/Pokhara Grande.jpeg',
        description: 'Premium lakeside hotel with stunning mountain views and top-tier facilities.',
        facilities: ['Free Wi-Fi', 'Lake View', 'Restaurant', 'Spa', 'Water Sports'],
        rooms: {
            'Standard': { price: 6500, capacity: 2, bedType: 'Single Bed', img:'admin/images/Standard.jpeg' },
            'Deluxe': { price: 7500, capacity: 3, bedType: 'Double Bed', img:  'admin/images/Deluxe.jpeg' },
            'Suite': { price: 9500, capacity: 4, bedType: 'King Bed', img: 'admin/images/Suite.jpeg' }
        }
    },
    'Hotel Mystic Mountain': {
        id: 5,
        location: 'Nagarkot, Nepal',
        rating: 4.0,
        reviews: 213,
        image: 'admin/images/Mystic.jpeg',
        description: 'Mountain retreat with panoramic Himalayan views and traditional Nepali hospitality.',
        facilities: ['Free Wi-Fi', 'Mountain View', 'Restaurant', 'Hiking Trails', 'Parking'],
        rooms: {
            'Standard': { price: 10000, capacity: 2, bedType: 'Single Bed', img:'admin/images/Standard.jpeg' },
            'Deluxe': { price: 11500, capacity: 3, bedType: 'Double Bed', img: 'admin/images/Deluxe.jpeg' },
            'Suite': { price: 13000, capacity: 4, bedType: 'King Bed', img: 'admin/images/Suite.jpeg' }
        }
    },
    'Pauwa hotel': {
        id: 6,
        location: 'Chitwan, Nepal',
        rating: 3.8,
        reviews: 156,
        image: 'admin/images/pauwa.jpeg',
        description: 'Jungle lodge experience with safari opportunities and nature activities.',
        facilities: ['Free Wi-Fi', 'Restaurant', 'Safari Tours', 'Garden', 'Parking'],
        rooms: {
            'Standard': { price: 1500, capacity: 2, bedType: 'Single Bed', img: 'admin/images/Standard.jpeg' },
            'Deluxe': { price: 1750, capacity: 3, bedType: 'Double Bed', img: 'admin/images/Deluxe.jpeg' },
            'Suite': { price: 2000, capacity: 4, bedType: 'King Bed', img:  'admin/images/Suite.jpeg' }
        }
    },
    'Lumbini green hotel': {
        id: 7,
        location: 'Rupandehi, Nepal',
        rating: 5.0,
        reviews: 298,
        image: 'admin/images/lumbini.jpeg',
        description: 'Luxury hotel near the sacred Lumbini pilgrimage site with excellent facilities.',
        facilities: ['Free Wi-Fi', 'Restaurant', 'Spa', 'Swimming Pool', 'Parking'],
        rooms: {
            'Standard': { price: 5000, capacity: 2, bedType: 'Single Bed', img:'admin/images/Standard.jpeg' },
            'Deluxe': { price: 6000, capacity: 3, bedType: 'Double Bed', img:'admin/images/Deluxe.jpeg' },
            'Suite': { price: 7000, capacity: 4, bedType: 'King Bed', img: 'admin/images/Suite.jpeg' }
        }
    },
    'Sarangkot Mountain Lodge': {
        id: 8,
        location: 'Pokhara, Nepal',
        rating: 5.0,
        reviews: 189,
        image: 'admin/images/Sarangkot Mountain Lodge.jpeg',
        description: 'Premium mountain lodge with sunrise views and exceptional service.',
        facilities: ['Free Wi-Fi', 'Mountain View', 'Restaurant', 'Yoga Studio', 'Parking'],
        rooms: {
            'Standard': { price: 20000, capacity: 2, bedType: 'Single Bed', img: 'admin/images/Standard.jpeg' },
            'Deluxe': { price: 24000, capacity: 3, bedType: 'Double Bed', img: 'admin/images/Deluxe.jpeg' },
            'Suite': { price: 28000, capacity: 4, bedType: 'King Bed', img: 'admin/images/Suite.jpeg' }
        }
    }
};

/* ================= RESERVATION STATE ================= */
let currentBooking = {
    hotel: null,
    checkin: null,
    checkout: null,
    guests: 1,
    rooms: 1,
    roomType: null,
    adults: 1,
    children: 0,
    totalPrice: 0,
    nights: 0
};

let bookings = JSON.parse(localStorage.getItem('nivaasBookings')) || [];

/* ================= OCCUPANCY DROPDOWN ================= */
function updateCount(type, delta) {
    const counters = {
        'rooms': { min: 1, max: 6 },
        'adults': { min: 1, max: 10 },
        'children': { min: 0, max: 6 }
    };

    const countElement = document.getElementById(`count-${type}`);
    if (!countElement) {
        return;
    }

    const current = parseInt(countElement.textContent, 10);
    const newValue = Math.max(counters[type].min, Math.min(counters[type].max, current + delta));
    countElement.textContent = newValue;

    updateSummaryText();
}

function updateSummaryText() {
    const roomsEl = document.getElementById('count-rooms');
    const adultsEl = document.getElementById('count-adults');
    const childrenEl = document.getElementById('count-children');
    const summaryEl = document.getElementById('summaryText');

    if (!roomsEl || !adultsEl || !childrenEl || !summaryEl) {
        return;
    }

    const rooms = roomsEl.textContent;
    const adults = adultsEl.textContent;
    const children = childrenEl.textContent;
    summaryEl.textContent =
        `${rooms} Room${rooms > 1 ? 's' : ''}, ${adults} Adult${adults > 1 ? 's' : ''}, ${children} Child${children !== '1' ? 'ren' : ''}`;
}

function toggleOccupancyDropdown() {
    const dropdown = document.getElementById('occupancyDropdown');
    if (!dropdown) {
        return;
    }
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
}

document.addEventListener('DOMContentLoaded', function() {
    updateSummaryText();
    document.addEventListener('click', function(e) {
        const wrapper = document.getElementById('occupancyWrapper');
        if (wrapper && !wrapper.contains(e.target)) {
            const occupancyDropdown = document.getElementById('occupancyDropdown');
            if (occupancyDropdown) {
                occupancyDropdown.style.display = 'none';
            }
        }
    });
});

/* ================= HOTEL DETAILS MODAL ================= */
function showHotelDetails(hotelName) {
    const hotel = hotels[hotelName];
    if (!hotel) return;

    const existingModal = document.getElementById('hotelDetailsModal');
    if (existingModal) {
        existingModal.remove();
    }

    const modal = document.createElement('div');
    modal.id = 'hotelDetailsModal';
    modal.className = 'modal-overlay active';
    modal.innerHTML = `
        <div class="hotel-details-container">
            <span class="close-btn" onclick="closeHotelDetails()">&times;</span>
            <div class="hotel-header">
                <img src="${hotel.image}" alt="${hotelName}" class="hotel-banner">
                <div class="hotel-header-info">
                    <h1>${hotelName}</h1>
                    <p class="location"><i class="fa-solid fa-location-dot"></i> ${hotel.location}</p>
                    <div class="hotel-rating">
                        <span class="stars">${'⭐'.repeat(Math.round(hotel.rating))}</span>
                        <span class="rating-text">${hotel.rating.toFixed(1)} (${hotel.reviews} reviews)</span>
                    </div>
                </div>
            </div>

            <div class="hotel-details-content">
                <div class="hotel-description">
                    <h3>About this property</h3>
                    <p>${hotel.description}</p>
                </div>

                <div class="facilities-section">
                    <h3>Facilities</h3>
                    <div class="facilities-grid">
                        ${hotel.facilities.map(f => `<div class="facility-badge"><i class="fa-solid fa-check"></i> ${f}</div>`).join('')}
                    </div>
                </div>

                <div class="rooms-section">
                    <h3>Select Room Type</h3>
                    <div class="rooms-grid">
                        ${Object.entries(hotel.rooms).map(([type, details]) => `
                            <div class="room-option" onclick="selectRoomType('${hotelName}', '${type}', ${details.price})">
                                <img src="${details.img}" alt="${type}" class="room-img">
                                <div class="room-details">
                                    <h4>${type} Room</h4>
                                    <p class="bed-type"><i class="fa-solid fa-bed"></i> ${details.bedType}</p>
                                    <p class="capacity"><i class="fa-solid fa-users"></i> Up to ${details.capacity} guests</p>
                                    <p class="price-tag">Rs. ${details.price.toLocaleString()}/night</p>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>

                <div class="booking-summary">
                    <h3>Booking Summary</h3>
                    <div id="bookingSummary" class="summary-details">
                        <p>Select dates and room to see pricing</p>
                    </div>
                    <button class="btn-proceed" onclick="proceedToBooking('${hotelName}')">
                        Continue to Booking
                    </button>
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeHotelDetails();
        }
    });
}

function closeHotelDetails() {
    const modal = document.getElementById('hotelDetailsModal');
    if (modal) modal.remove();
}

function selectRoomType(hotelName, roomType, price) {
    const checkinDate = document.getElementById('checkinDate').value;
    const checkoutDate = document.getElementById('checkoutDate').value;

    if (!checkinDate || !checkoutDate) {
        alert('Please select check-in and check-out dates first');
        return;
    }

    const checkin = new Date(checkinDate);
    const checkout = new Date(checkoutDate);
    const nights = Math.ceil((checkout - checkin) / (1000 * 60 * 60 * 24));

    if (nights <= 0) {
        alert('Invalid dates');
        return;
    }

    currentBooking.hotel = hotelName;
    currentBooking.roomType = roomType;
    currentBooking.checkin = checkinDate;
    currentBooking.checkout = checkoutDate;
    currentBooking.nights = nights;
    currentBooking.totalPrice = price * nights;

    const summary = document.getElementById('bookingSummary');
    if (summary) {
        const adults = document.getElementById('count-adults').textContent;
        const children = document.getElementById('count-children').textContent;
        const rooms = document.getElementById('count-rooms').textContent;
        
        summary.innerHTML = `
            <div class="summary-row">
                <span>Hotel:</span>
                <strong>${hotelName}</strong>
            </div>
            <div class="summary-row">
                <span>Room Type:</span>
                <strong>${roomType} Room</strong>
            </div>
            <div class="summary-row">
                <span>Check-in:</span>
                <strong>${new Date(checkinDate).toDateString()}</strong>
            </div>
            <div class="summary-row">
                <span>Check-out:</span>
                <strong>${new Date(checkoutDate).toDateString()}</strong>
            </div>
            <div class="summary-row">
                <span>Nights:</span>
                <strong>${nights} night${nights > 1 ? 's' : ''}</strong>
            </div>
            <div class="summary-row">
                <span>Guests:</span>
                <strong>${adults} adult${adults > 1 ? 's' : ''}, ${children} child${children !== '1' ? 'ren' : ''}</strong>
            </div>
            <div class="summary-row">
                <span>Rooms:</span>
                <strong>${rooms}</strong>
            </div>
            <div class="summary-divider"></div>
            <div class="summary-row total-price">
                <span>Total Price:</span>
                <strong>Rs. ${currentBooking.totalPrice.toLocaleString()}</strong>
            </div>
        `;
    }
}

function proceedToBooking(hotelName) {
    if (!currentBooking.roomType) {
        alert('Please select a room type');
        return;
    }

    closeHotelDetails();
    openBookingForm(hotelName);
}

function formatBookingDate(dateString) {
    const parsed = new Date(dateString);
    if (Number.isNaN(parsed.getTime())) {
        return dateString || '';
    }
    return parsed.toLocaleDateString('en-GB');
}

/* ================= BOOKING FORM ================= */
function openBookingForm(hotelName) {
    const modal = document.getElementById('reservation');
    const form = document.getElementById('reservationForm');

    // Set hotel name
    document.getElementById('hotelName').value = hotelName;
    document.getElementById('checkinInput').value = formatBookingDate(currentBooking.checkin);
    document.getElementById('checkoutInput').value = formatBookingDate(currentBooking.checkout);
    document.getElementById('roomTypeInput').value = currentBooking.roomType;

    modal.style.display = 'flex';
    modal.scrollIntoView({ behavior: 'smooth' });
}

async function submitForm(event) {
    event.preventDefault();

    const adults = parseInt(document.getElementById('count-adults').textContent, 10) || 1;
    const children = parseInt(document.getElementById('count-children').textContent, 10) || 0;
    const rooms = parseInt(document.getElementById('count-rooms').textContent, 10) || 1;

    const booking = {
        id: '',
        hotel: document.getElementById('hotelName').value,
        name: document.getElementById('name').value,
        email: document.getElementById('email').value,
        phone: document.getElementById('phone').value,
        checkin: currentBooking.checkin,
        checkout: currentBooking.checkout,
        roomType: currentBooking.roomType,
        nights: currentBooking.nights,
        guests: adults,
        children: children,
        rooms: rooms,
        totalPrice: currentBooking.totalPrice,
        status: 'Confirmed',
        bookingDate: new Date().toLocaleDateString(),
        paymentMethod: document.getElementById('paymentMethod').value
    };

    try {
        const response = await fetch('booking/create-booking.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                hotel: booking.hotel,
                name: booking.name,
                email: booking.email,
                phone: booking.phone,
                checkin: booking.checkin,
                checkout: booking.checkout,
                roomType: booking.roomType,
                adults: booking.guests,
                children: booking.children,
                rooms: booking.rooms,
                totalPrice: booking.totalPrice,
                paymentMethod: booking.paymentMethod
            })
        });

        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Booking request failed.');
        }

        booking.id = result.booking_id;
        booking.status = (result.status || 'confirmed').charAt(0).toUpperCase() + (result.status || 'confirmed').slice(1);

        bookings.push(booking);
        localStorage.setItem('nivaasBookings', JSON.stringify(bookings));
        showConfirmation(booking);
    } catch (error) {
        alert(error.message || 'Unable to confirm booking right now. Please try again.');
    }
}

function showConfirmation(booking) {
    const confirmationDiv = document.getElementById('confirmation');
    confirmationDiv.innerHTML = `
        <div class="confirm-overlay">
            <div class="confirm-popup">
                <div class="confirm-header">
                    <i class="fa-solid fa-check-circle" style="color: #28a745; font-size: 3rem;"></i>
                    <h2>Booking Confirmed!</h2>
                </div>
                
                <div class="confirm-details">
                    <div class="detail-row">
                        <span class="label">Booking ID:</span>
                        <span class="value">${booking.id}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Hotel:</span>
                        <span class="value">${booking.hotel}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Guest Name:</span>
                        <span class="value">${booking.name}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Check-in:</span>
                        <span class="value">${booking.checkin}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Check-out:</span>
                        <span class="value">${booking.checkout}</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Room Type:</span>
                        <span class="value">${booking.roomType} (${booking.nights} nights)</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Total Guests:</span>
                        <span class="value">${booking.guests} adults, ${booking.children} children</span>
                    </div>
                    <div class="detail-row total">
                        <span class="label">Total Amount:</span>
                        <span class="value">Rs. ${booking.totalPrice.toLocaleString()}</span>
                    </div>
                </div>

                <p class="confirm-message">A confirmation email has been sent to ${booking.email}</p>
                
                <div class="confirm-buttons">
                    <button onclick="closeModal()" class="btn-ok">Done</button>
                    <button onclick="viewMyBookings()" class="btn-view">View My Bookings</button>
                </div>
            </div>
        </div>
    `;

    confirmationDiv.classList.add('active');
}

/* ================= MY BOOKINGS SECTION ================= */
function viewMyBookings() {
    closeModal();
    showBookingsModal();
}

function showBookingsModal() {
    const modal = document.createElement('div');
    modal.id = 'myBookingsModal';
    modal.className = 'modal-overlay active';
    modal.innerHTML = `
        <div class="bookings-container">
            <span class="close-btn" onclick="closeBookingsModal()">&times;</span>
            <h2>My Bookings</h2>
            
            <div class="bookings-content">
                ${bookings.length === 0 ? `
                    <div class="no-bookings">
                        <i class="fa-solid fa-inbox"></i>
                        <p>No bookings yet</p>
                        <p class="text-muted">Start your journey by booking a hotel today</p>
                    </div>
                ` : `
                    <div class="bookings-list">
                        ${bookings.map(b => `
                            <div class="booking-item">
                                <div class="booking-left">
                                    <div class="booking-header">
                                        <h3>${b.hotel}</h3>
                                        <span class="booking-id">${b.id}</span>
                                    </div>
                                    <div class="booking-details">
                                        <p><i class="fa-solid fa-calendar"></i> ${b.checkin} to ${b.checkout}</p>
                                        <p><i class="fa-solid fa-users"></i> ${b.guests} adults, ${b.children} children</p>
                                        <p><i class="fa-solid fa-door-open"></i> ${b.roomType} Room (${b.nights} nights)</p>
                                    </div>
                                </div>
                                <div class="booking-right">
                                    <div class="booking-price">Rs. ${b.totalPrice.toLocaleString()}</div>
                                    <span class="status-badge status-${b.status.toLowerCase()}">${b.status}</span>
                                    <button onclick="cancelBooking('${b.id}')" class="btn-cancel">Cancel</button>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                `}
            </div>
        </div>
    `;

    document.body.appendChild(modal);
}

function closeBookingsModal() {
    const modal = document.getElementById('myBookingsModal');
    if (modal) modal.remove();
}

function cancelBooking(bookingId) {
    if (confirm('Are you sure you want to cancel this booking?')) {
        bookings = bookings.filter(b => b.id !== bookingId);
        localStorage.setItem('nivaasBookings', JSON.stringify(bookings));
        closeBookingsModal();
        showBookingsModal();
    }
}

