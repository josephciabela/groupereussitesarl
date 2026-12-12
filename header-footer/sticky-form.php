<?php
// Sticky Contact Form Widget
// Include this file before closing </body> tag
?>
<!-- Sticky Contact Form Widget -->
<div id="stickyContactWidget" class="sticky-contact-widget">
  <!-- Tab button (header only, always visible) -->
  <button id="stickyToggleBtn" class="sticky-widget-tab" aria-label="Contactez-nous">
    <span class="tab-label">Contactez-nous</span>
    <i class="bi bi-envelope"></i>
  </button>

  <!-- Form Container (expands on click) -->
  <div class="sticky-form-container">
    <div class="sticky-form-header">
      <h4>Contactez-nous</h4>
      <button id="stickyCloseBtn" class="sticky-close-btn" aria-label="Fermer">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>

    <div class="sticky-form-body">
      <form action="forms/contact.php" method="post" class="php-email-form">
        
        <!-- Name field -->
        <div class="form-floating mb-2">
          <input type="text" class="form-control" id="stickyName" name="nom" placeholder="Nom complet" required="">
          <label for="stickyName">Nom complet</label>
        </div>

        <!-- Phone field -->
        <div class="form-floating mb-2">
          <input type="text" class="form-control" id="stickyPhone" name="tel" placeholder="Téléphone">
          <label for="stickyPhone">Téléphone</label>
        </div>

        <!-- Email field -->
        <div class="form-floating mb-2">
          <input type="email" class="form-control" id="stickyEmail" name="email" placeholder="Adresse e-mail" required="">
          <label for="stickyEmail">E-mail</label>
        </div>

        <!-- Message field -->
        <div class="form-floating mb-3">
          <textarea class="form-control" id="stickyMessage" name="message" rows="3" placeholder="Votre message" style="height: 100px" required=""></textarea>
          <label for="stickyMessage">Message</label>
        </div>

        <!-- Loading, error, and success messages -->
        <div class="sticky-form-messages">
          <div class="loading" style="display: none;">Chargement...</div>
          <div class="error-message" style="display: none;"></div>
          <div class="sent-message" style="display: none;">Merci! Votre message a été envoyé.</div>
        </div>

        <!-- Submit button -->
        <button type="submit" class="btn-sticky-submit">Envoyer</button>
      </form>
    </div>
  </div>
</div>
