document.addEventListener('click', async (e) => {

    // Find Add to Cart button
    const add = e.target.closest('[data-add-cart]');

    if (!add || add.disabled) return;

    // Save original button text
    const originalText = add.textContent;

    // Disable button during request
    add.disabled = true;
    add.textContent = 'Adding...';

    try {

        // Prepare request data
        const body = new URLSearchParams({
            product_id: add.dataset.addCart,
            csrf: add.dataset.csrf
        });

        // Send request to PHP API
        const response = await fetch(
            '/api/cart/add.php',
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: body.toString()
            }
        );
        // Read server response
        const data = await response.json();

        // Keep loading state visible for at least 500ms
        await new Promise(resolve => setTimeout(resolve, 500));

        // Check response
        if (!response.ok || !data.ok) {
            throw new Error(data.message || 'Unable to add product');
        }

        // Success message
        add.textContent = 'Added ✓';
        add.classList.add('added');

        // Restore button after 1.2 seconds
        setTimeout(() => {
            add.textContent = originalText;
            add.classList.remove('added');
            add.disabled = false;
        }, 1200);

    } catch (error) {

        // Show error
        alert(error.message || 'Network error. Please try again.');

        // Restore button
        add.textContent = originalText;
        add.disabled = false;
    }

});
