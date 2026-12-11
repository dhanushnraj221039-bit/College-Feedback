/**
 * College Feedback Management System - Client-side Interactivity
 */
document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile sidebar drawer toggle (Admin Portal)
  const menuBtn = document.getElementById('mobileMenuBtn');
  const sidebar = document.getElementById('adminSidebar');
  const overlay = document.getElementById('sidebarOverlay');

  if (menuBtn && sidebar && overlay) {
    const closeDrawer = () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('open');
    };
    menuBtn.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      overlay.classList.toggle('open');
    });
    overlay.addEventListener('click', closeDrawer);
  }

  // 2. Dismissible alert banners
  document.querySelectorAll('.alert-close').forEach((btn) => {
    btn.addEventListener('click', () => {
      const alert = btn.closest('.alert');
      if (alert) alert.remove();
    });
  });

  // 3. Password visibility toggles
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-toggle-password');
      const input = document.getElementById(targetId);
      if (!input) return;
      const isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';
      btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
    });
  });

  // 4. Demo credential quick-fill buttons on Login Pages
  document.querySelectorAll('[data-fill-user]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const userField = document.getElementById(btn.getAttribute('data-user-target') || 'login_id');
      const passField = document.getElementById(btn.getAttribute('data-pass-target') || 'password');
      if (userField) userField.value = btn.getAttribute('data-fill-user') || '';
      if (passField) passField.value = btn.getAttribute('data-fill-pass') || '';
      if (userField) userField.focus();
    });
  });

  // 5. Generic modal open / close handlers
  document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const id = trigger.getAttribute('data-modal-open');
      const modal = document.getElementById(id);
      if (modal) modal.classList.add('open');
    });
  });

  document.querySelectorAll('[data-modal-close]').forEach((closer) => {
    closer.addEventListener('click', () => {
      const modal = closer.closest('.modal-backdrop');
      if (modal) modal.classList.remove('open');
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) backdrop.classList.remove('open');
    });
  });

  // 6. Live average rating preview + character counter on Feedback Form
  const feedbackForm = document.getElementById('feedbackForm');
  if (feedbackForm) {
    const liveAvgEl = document.getElementById('liveAveragePreview');
    const answeredCountEl = document.getElementById('answeredCount');
    const totalParams = parseInt(feedbackForm.getAttribute('data-param-count') || '0', 10);

    const recalculateAverage = () => {
      const checked = feedbackForm.querySelectorAll('input[type="radio"]:checked');
      let sum = 0;
      checked.forEach((input) => {
        sum += parseInt(input.value, 10) || 0;
      });
      if (answeredCountEl) {
        answeredCountEl.textContent = `${checked.length} / ${totalParams}`;
      }
      if (liveAvgEl) {
        liveAvgEl.textContent = checked.length > 0 ? (sum / checked.length).toFixed(2) + ' / 5.00' : '0.00 / 5.00';
      }
    };

    feedbackForm.querySelectorAll('input[type="radio"]').forEach((radio) => {
      radio.addEventListener('change', recalculateAverage);
    });
    recalculateAverage();

    const commentBox = document.getElementById('comments');
    const charCount = document.getElementById('commentCharCount');
    if (commentBox && charCount) {
      const updateChars = () => {
        charCount.textContent = `${commentBox.value.length} / 1000 characters`;
      };
      commentBox.addEventListener('input', updateChars);
      updateChars();
    }
  }

  // 7. Confirmation prompts for delete actions
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      const msg = form.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });
});
