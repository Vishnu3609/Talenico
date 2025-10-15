// Responsive nav toggle
const navToggle = document.getElementById('nav-toggle');
const navList = document.getElementById('nav-list');
navToggle.addEventListener('click', () => navList.classList.toggle('open'));

// Sticky nav & highlight active section on scroll
const navLinks = document.querySelectorAll('.nav-link');
const sections = document.querySelectorAll('section');
const offset = 60;
window.addEventListener('scroll', () => {
  let fromTop = window.scrollY + offset + 1;
  navLinks.forEach(link => link.classList.remove('active'));
  sections.forEach(section => {
    if(fromTop > section.offsetTop && fromTop < section.offsetTop + section.offsetHeight) {
      const targetLink = document.querySelector('.nav-link[href="#' + section.id + '"]');
      if(targetLink) targetLink.classList.add('active');
    }
  });
});

// Smooth scroll for nav links
navLinks.forEach(link => {
  link.addEventListener('click', function (e) {
    if(this.hash) {
      e.preventDefault();
      const target = document.querySelector(this.hash);
      if(target) window.scrollTo({top: target.offsetTop - 58, behavior: 'smooth'});
      navList.classList.remove('open');
    }
  });
});

// Animate fade-in elements on scroll
const fadeEls = document.querySelectorAll('.fade-in');
const fadeInObserver = new IntersectionObserver((entries, observer) => {
  entries.forEach(entry => {
    if(entry.isIntersecting){
      entry.target.classList.add('appear');
      observer.unobserve(entry.target);
    }
  });
}, {threshold:0.23});
fadeEls.forEach(el => fadeInObserver.observe(el));

// Back to top button logic
const backToTop = document.getElementById('back-to-top');
window.addEventListener('scroll', () => {
  if(window.scrollY > 300) backToTop.classList.add('show');
  else backToTop.classList.remove('show');
});
backToTop.addEventListener('click', () => window.scrollTo({top:0, behavior:'smooth'}));

// Modal open/close
const modal = document.getElementById('applyModal');
const openBtn = document.getElementById('applyBtn');
const closeBtn = document.getElementById('closeModal');
openBtn.addEventListener('click', e => {
  e.preventDefault();
  modal.style.display = 'block';
  modal.setAttribute('aria-hidden', 'false');
});
closeBtn.addEventListener('click', () => {
  modal.style.display = 'none';
  modal.setAttribute('aria-hidden', 'true');
});
window.addEventListener('click', e => {
  if(e.target === modal) {
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
  }
});

// Form submission using modalForm
const modalForm = document.getElementById('modalForm');
const formMessage = document.getElementById('form-message');

function validateEmail(email) {
  return /^\S+@\S+\.\S+$/.test(email);
}
function validatePhone(phone) {
  return /^[6-9]\d{9}$/.test(phone);
}

modalForm.addEventListener('submit', function (e) {
  e.preventDefault();
  formMessage.style.color = '#e25555';
  formMessage.textContent = "";

  const name = modalForm.name.value.trim();
  const email = modalForm.email.value.trim();
  const phone = modalForm.phone.value.trim();
  const father_name = modalForm.father_name.value.trim();
  const qualification = modalForm.qualification.value.trim();
  const status = modalForm.status.value;
  const gender = modalForm.gender.value;
  const resume = modalForm.resume.files[0];

  if (!name || !email || !phone || !father_name || !qualification || !status || !gender || !resume) {
    formMessage.textContent = "All fields are required.";
    return;
  }
  if (!validateEmail(email)) {
    formMessage.textContent = "Enter a valid email address.";
    return;
  }
  if (!validatePhone(phone)) {
    formMessage.textContent = "Enter a valid 10-digit phone number.";
    return;
  }
  if (resume.type !== "application/pdf" || resume.size > 2 * 1024 * 1024) {
    formMessage.textContent = "Resume must be a PDF file under 2MB.";
    return;
  }

  formMessage.textContent = "Submitting...";

  const data = new FormData(modalForm);
  fetch('contact.php', { method: 'POST', body: data })
    .then(response => response.json())
    .then(data => {
      formMessage.style.color = data.success ? "#17a2a9" : "#e25555";
      formMessage.textContent = data.message;
      if (data.success) {
        modal.style.display = 'none';
        modalForm.reset();
        modal.setAttribute('aria-hidden', 'true');
      }
    })
    .catch(() => {
      formMessage.textContent = "There was an error. Please try again.";
    });
});
