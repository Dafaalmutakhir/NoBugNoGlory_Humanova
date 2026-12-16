const countdown = document.querySelector('[data-countdown]');

if (countdown) {
    const openingTime = new Date(countdown.dataset.countdown).getTime();

    const updateCountdown = () => {
        const remainingSeconds = Math.max(0, Math.floor((openingTime - Date.now()) / 1000));
        const days = Math.floor(remainingSeconds / 86400);
        const hours = Math.floor((remainingSeconds % 86400) / 3600);
        const minutes = Math.floor((remainingSeconds % 3600) / 60);
        const seconds = remainingSeconds % 60;

        countdown.textContent = [days, hours, minutes, seconds]
            .map((part) => String(part).padStart(2, '0'))
            .join(':');

        if (remainingSeconds === 0) {
            window.location.reload();
        }
    };

    updateCountdown();
    window.setInterval(updateCountdown, 1000);
}
