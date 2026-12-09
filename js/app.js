// AutoCare: интерфейстің клиенттік (браузер) бөлігі.
// Маңызды тексерістердің бәрі серверде (PHP) қайталанады, JS тек ыңғайлылық үшін.

document.addEventListener("DOMContentLoaded", () => {

  // 1. Мобильді мәзір
  const menuButton = document.querySelector(".menu-toggle");
  const nav = document.querySelector(".main-nav");
  if (menuButton && nav) {
    menuButton.addEventListener("click", () => {
      const opened = nav.classList.toggle("open");
      menuButton.setAttribute("aria-expanded", String(opened));
    });
  }

  // 2. Жою алдында растау терезесі
  document.querySelectorAll("form[data-confirm]").forEach(form => {
    form.addEventListener("submit", event => {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  // 3. Бұрын тіркелген көлік таңдалса, жаңа көлік өрістерін жасыру
  const vehicleSelect = document.getElementById("vehicleSelect");
  const newVehicleFields = document.getElementById("newVehicleFields");
  if (vehicleSelect && newVehicleFields) {
    const toggleVehicleFields = () => {
      const isNew = vehicleSelect.value === "new";
      newVehicleFields.hidden = !isNew;
      newVehicleFields.querySelectorAll("input[name=car_make], input[name=car_model]")
        .forEach(input => { input.required = isNew; });
    };
    vehicleSelect.addEventListener("change", toggleVehicleFields);
    toggleVehicleFields();
  } else if (newVehicleFields) {
    newVehicleFields.querySelectorAll("input[name=car_make], input[name=car_model]")
      .forEach(input => { input.required = true; });
  }

  // 4. Жұмыс кестесі: жексенбі — демалыс, сенбі — 10:00–16:00
  const dateInput = document.getElementById("bookingDate");
  const timeSelect = document.getElementById("bookingTime");
  const hint = document.getElementById("dateHint");
  const saturdaySlots = ["10:00", "11:00", "12:00", "14:00", "15:00"];

  if (dateInput && timeSelect) {
    const updateSlots = () => {
      if (!dateInput.value) return;
      const day = new Date(dateInput.value + "T00:00:00").getDay(); // 0 = жексенбі, 6 = сенбі
      const isSunday = day === 0;
      const isSaturday = day === 6;

      [...timeSelect.options].forEach(option => {
        if (!option.value) return;
        option.disabled = isSunday || (isSaturday && !saturdaySlots.includes(option.value));
      });
      if (timeSelect.selectedOptions[0] && timeSelect.selectedOptions[0].disabled) {
        timeSelect.value = "";
      }

      if (hint) {
        hint.textContent = isSunday
          ? "Жексенбі — демалыс күні. Басқа күнді таңдаңыз."
          : isSaturday
            ? "Сенбі күні 10:00–16:00 аралығында жұмыс істейміз."
            : "Дүйсенбі – жұма: 09:00–18:00 (13:00 — түскі үзіліс).";
        hint.classList.toggle("field-hint-warning", isSunday);
      }
      dateInput.setCustomValidity(isSunday ? "Жексенбі — демалыс күні." : "");
    };
    dateInput.addEventListener("change", updateSlots);
    updateSlots();
  }
});
