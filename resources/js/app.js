const header = document.querySelector('[data-site-header]');
const menuToggle = document.querySelector('[data-menu-toggle]');
const navigation = document.querySelector('[data-site-nav]');

document.documentElement.classList.add('js-ready');

const roomList = document.querySelector('[data-room-list]');
const addRoomButton = document.querySelector('[data-add-room]');
const roomEditorForm = document.querySelector('#admin-content-editor');
const saveRoomsButton = document.querySelector('[data-save-rooms]');
const setAdminImageFile = (fileInput, file, status, showImage) => {
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!allowedTypes.includes(file.type) || file.size > 5 * 1024 * 1024) {
        if (status) status.textContent = 'Choose a JPG, PNG, or WebP image up to 5 MB.';
        fileInput.value = '';
        return;
    }

    const transfer = new DataTransfer();
    transfer.items.add(file);
    fileInput.files = transfer.files;
    showImage(file);
};

if (roomList && addRoomButton) {
    const roomDialog = document.querySelector('[data-room-dialog]');
    const roomDialogForm = roomDialog?.querySelector('[data-room-dialog-form]');
    const roomDialogFields = roomDialog?.querySelector('[data-room-dialog-fields]');
    let draftRoom = null;

    const showRoomImage = (roomItem, file) => {
        const previewUrl = URL.createObjectURL(file);
        roomItem.querySelectorAll('[data-room-preview], .admin-room-card__thumb').forEach((preview) => {
            if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
            preview.src = previewUrl;
        });

        const uploadPlaceholder = roomItem.querySelector('[data-room-upload-placeholder]');
        if (uploadPlaceholder) uploadPlaceholder.hidden = true;

        const status = roomItem.querySelector('[data-room-upload-status]');
        if (status) status.textContent = `${file.name} · ${(file.size / (1024 * 1024)).toFixed(1)} MB`;
    };

    const setRoomImage = (roomItem, fileInput, file) => {
        const status = roomItem.querySelector('[data-room-upload-status]');
        setAdminImageFile(fileInput, file, status, (selectedFile) => showRoomImage(roomItem, selectedFile));
    };

    const syncRoomName = (roomItem) => {
        const select = roomItem.querySelector('[data-room-name-select]');
        const value = roomItem.querySelector('[data-room-name-value]');
        const customWrap = roomItem.querySelector('[data-room-name-custom-wrap]');
        const customInput = roomItem.querySelector('[data-room-name-custom]');
        const summaryName = roomItem.querySelector('[data-room-summary-name]');
        if (!select || !value || !customWrap || !customInput) return;

        const isCustom = select.value === 'other';
        customWrap.hidden = !isCustom;
        customInput.required = isCustom;
        value.value = isCustom ? customInput.value : select.value;
        if (summaryName) summaryName.textContent = value.value || 'New room';
    };

    const setRoomItemIndex = (roomItem, index) => {
        roomItem.querySelectorAll('[name], [id], [for]').forEach((element) => {
            if (element.name) {
                element.name = element.name.replace(/rooms\[types\]\[\d+\]/, `rooms[types][${index}]`);
            }
            if (element.id) {
                element.id = element.id.replace(/room-\d+/, `room-${index}`);
            }
            if (element.htmlFor) {
                element.htmlFor = element.htmlFor.replace(/room-\d+/, `room-${index}`);
            }
        });
    };

    const renumberRoomItems = () => {
        const roomItems = [...roomList.querySelectorAll('[data-room-item]')];
        roomItems.forEach((roomItem, index) => {
            setRoomItemIndex(roomItem, index);
            const title = roomItem.querySelector('.admin-room-card__title small');
            if (title) {
                title.textContent = title.textContent.replace(/Room \d+/, `Room ${index + 1}`);
            }
        });

        const roomCount = roomItems.length;
        const countLabel = document.querySelector('[data-room-count-label]');
        const count = document.querySelector('[data-room-count]');
        if (count) count.textContent = roomCount;
        if (countLabel) countLabel.textContent = roomCount === 1 ? 'room' : 'rooms';
    };

    roomList.querySelectorAll('[data-room-item]').forEach(syncRoomName);

    addRoomButton.addEventListener('click', () => {
        const roomItems = [...roomList.querySelectorAll('[data-room-item]')];
        const template = roomItems.at(-1);
        if (!template || !roomDialog || !roomDialogFields) return;

        const newRoom = template.cloneNode(true);
        setRoomItemIndex(newRoom, roomItems.length);
        newRoom.open = true;

        newRoom.querySelectorAll('input, textarea, select').forEach((element) => {
            if (element.type === 'checkbox') {
                element.checked = false;
            } else if (element.type !== 'file' && element.type !== 'hidden') {
                element.value = '';
            }
        });

        newRoom.querySelectorAll('input[type="hidden"]').forEach((element) => {
            element.value = '';
        });

        const photoInput = newRoom.querySelector('[data-room-file]');
        if (photoInput) photoInput.required = true;

        newRoom.querySelectorAll('img').forEach((image) => {
            image.removeAttribute('src');
        });
        newRoom.querySelectorAll('[data-room-upload-placeholder]').forEach((placeholder) => {
            placeholder.hidden = false;
        });

        const summaryTitle = newRoom.querySelector('.admin-room-card__title small');
        const summaryName = newRoom.querySelector('[data-room-summary-name]');
        const summaryPrice = newRoom.querySelector('[data-room-summary-price]');
        if (summaryTitle) summaryTitle.textContent = `Room ${roomItems.length + 1} · Room category`;
        if (summaryName) summaryName.textContent = 'New room';
        if (summaryPrice) summaryPrice.textContent = 'Set a rate';
        newRoom.querySelectorAll('.admin-error').forEach((error) => error.remove());
        newRoom.querySelector('.admin-room-card__actions')?.remove();
        syncRoomName(newRoom);

        draftRoom = newRoom;
        roomDialogFields.replaceChildren(newRoom);
        roomDialog.showModal();
        newRoom.querySelector('[data-room-name-select]')?.focus();
    });

    const commitDraftRoom = () => {
        if (!draftRoom) return false;
        roomList.appendChild(draftRoom);
        draftRoom = null;
        renumberRoomItems();

        return true;
    };

    const draftHasRoomContent = () => [...draftRoom.querySelectorAll('input, textarea, select')].some((element) => {
        if (element.type === 'hidden') return false;
        if (element.type === 'file') return element.files?.length > 0;
        if (element.type === 'checkbox') return element.checked;

        return element.value.trim() !== '';
    });

    roomDialogForm?.addEventListener('submit', (event) => {
        event.preventDefault();
    });

    saveRoomsButton?.addEventListener('click', () => {
        if (!(roomDialogForm instanceof HTMLFormElement)
            || !(roomEditorForm instanceof HTMLFormElement)
            || !draftRoom) {
            return;
        }

        if (draftHasRoomContent()) {
            if (!roomDialogForm.reportValidity() || !commitDraftRoom()) return;
        } else {
            draftRoom.remove();
            draftRoom = null;
        }

        roomDialog?.close();
        roomEditorForm.requestSubmit();
    });

    roomDialog?.querySelectorAll('[data-room-dialog-cancel]').forEach((button) => {
        button.addEventListener('click', () => roomDialog.close());
    });

    roomDialog?.addEventListener('close', () => {
        if (!draftRoom) return;

        draftRoom.querySelectorAll('img').forEach((image) => {
            if (image.src.startsWith('blob:')) URL.revokeObjectURL(image.src);
        });
        draftRoom.remove();
        draftRoom = null;
    });

    roomList.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-room]');
        if (!removeButton || !(roomEditorForm instanceof HTMLFormElement)) return;

        const roomItems = [...roomList.querySelectorAll('[data-room-item]')];
        if (roomItems.length === 1) {
            removeButton.closest('[data-room-item]').querySelector('[data-room-name-select]')?.focus();
            window.alert('At least one room is required.');
            return;
        }

        const roomItem = removeButton.closest('[data-room-item]');
        if (!roomItem) return;

        roomItem.remove();
        renumberRoomItems();
        roomEditorForm.requestSubmit();
    });

    const handleRoomInput = (event) => {
        const roomItem = event.target.closest('[data-room-item]');
        if (!roomItem) return;

        if (event.target.matches('[data-room-name-custom]')) {
            syncRoomName(roomItem);
        }

        if (event.target.name?.endsWith('[price]')) {
            const summaryPrice = roomItem.querySelector('[data-room-summary-price]');
            if (summaryPrice) summaryPrice.textContent = event.target.value || 'Set a rate';
        }
    };

    const handleRoomChange = (event) => {
        const roomItem = event.target.closest('[data-room-item]');
        if (roomItem && event.target.matches('[data-room-name-select]')) {
            syncRoomName(roomItem);
        }

        if (event.target.matches('[data-room-file]') && roomItem && event.target.files?.[0]) {
            setRoomImage(roomItem, event.target, event.target.files[0]);
        }
    };

    const roomInteractionRoots = [roomList, roomDialogForm].filter(Boolean);

    roomInteractionRoots.forEach((root) => {
        root.addEventListener('input', handleRoomInput);
        root.addEventListener('change', handleRoomChange);

        root.addEventListener('dragover', (event) => {
            const dropzone = event.target.closest('[data-room-dropzone]');
            if (!dropzone) return;

            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
            dropzone.classList.add('is-dragging');
        });

        root.addEventListener('dragleave', (event) => {
            event.target.closest('[data-room-dropzone]')?.classList.remove('is-dragging');
        });

        root.addEventListener('drop', (event) => {
            const dropzone = event.target.closest('[data-room-dropzone]');
            if (!dropzone) return;

            event.preventDefault();
            dropzone.classList.remove('is-dragging');

            const file = [...event.dataTransfer.files].find((item) => item.type.startsWith('image/'));
            const roomItem = dropzone.closest('[data-room-item]');
            const fileInput = dropzone.querySelector('[data-room-file]');
            if (file && roomItem && fileInput) setRoomImage(roomItem, fileInput, file);
        });
    });
}

const galleryList = document.querySelector('[data-gallery-list]');
const addGalleryButton = document.querySelector('[data-add-gallery]');
const galleryEditorForm = document.querySelector('#admin-content-editor');
const saveGalleryButton = document.querySelector('[data-save-gallery]');

if (galleryList && addGalleryButton) {
    const galleryDialog = document.querySelector('[data-gallery-dialog]');
    const galleryDialogForm = galleryDialog?.querySelector('[data-gallery-dialog-form]');
    const galleryDialogFields = galleryDialog?.querySelector('[data-gallery-dialog-fields]');
    const previewUrls = new WeakMap();
    let draftGalleryItem = null;

    const setGalleryItemIndex = (galleryItem, index) => {
        galleryItem.querySelectorAll('[name], [id], [for]').forEach((element) => {
            if (element.name) {
                element.name = element.name.replace(/gallery\[images\]\[\d+\]/, `gallery[images][${index}]`);
            }
            if (element.id) {
                element.id = element.id.replace(/gallery-\d+/, `gallery-${index}`);
            }
            if (element.htmlFor) {
                element.htmlFor = element.htmlFor.replace(/gallery-\d+/, `gallery-${index}`);
            }
        });
    };

    const renumberGalleryItems = () => {
        const galleryItems = [...galleryList.querySelectorAll('[data-gallery-item]')];
        galleryItems.forEach((galleryItem, index) => {
            setGalleryItemIndex(galleryItem, index);
            const summaryIndex = galleryItem.querySelector('[data-gallery-summary-index]');
            if (summaryIndex) summaryIndex.textContent = `Image ${index + 1}`;
        });

        const count = document.querySelector('[data-gallery-count]');
        if (count) count.textContent = galleryItems.length;
        addGalleryButton.disabled = galleryItems.length >= 18;
        galleryList.querySelectorAll('[data-remove-gallery-image]').forEach((button) => {
            button.disabled = galleryItems.length <= 6;
        });
    };

    const clearDraftImageUrls = (galleryItem) => {
        galleryItem.querySelectorAll('img').forEach((image) => {
            const previewUrl = previewUrls.get(image);
            if (previewUrl) URL.revokeObjectURL(previewUrl);
        });
    };

    galleryList.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-gallery-image]');
        if (!removeButton || removeButton.disabled || !(galleryEditorForm instanceof HTMLFormElement)) return;
        if (!galleryEditorForm.reportValidity()) return;

        const galleryItem = removeButton.closest('[data-gallery-item]');
        if (!galleryItem) return;

        clearDraftImageUrls(galleryItem);
        galleryItem.remove();
        renumberGalleryItems();
        galleryEditorForm.requestSubmit();
    });

    const showGalleryImage = (galleryItem, file) => {
        galleryItem.querySelectorAll('[data-gallery-thumb]').forEach((image) => {
            const previousUrl = previewUrls.get(image);
            if (previousUrl) URL.revokeObjectURL(previousUrl);

            const previewUrl = URL.createObjectURL(file);
            previewUrls.set(image, previewUrl);
            image.src = previewUrl;
        });

        const status = galleryItem.querySelector('[data-gallery-upload-status]');
        if (status) status.textContent = `${file.name} · ${(file.size / (1024 * 1024)).toFixed(1)} MB`;
    };

    addGalleryButton.addEventListener('click', () => {
        const galleryItems = [...galleryList.querySelectorAll('[data-gallery-item]')];
        const template = galleryItems.at(-1);
        if (!template || !galleryDialog || !galleryDialogFields || galleryItems.length >= 18) return;

        const newGalleryItem = template.cloneNode(true);
        setGalleryItemIndex(newGalleryItem, galleryItems.length);
        newGalleryItem.open = true;

        newGalleryItem.querySelectorAll('input, textarea, select').forEach((element) => {
            if (element.type === 'file') {
                element.value = '';
                element.required = true;
            } else {
                element.value = '';
            }
        });
        newGalleryItem.querySelectorAll('img').forEach((image) => image.removeAttribute('src'));
        newGalleryItem.querySelectorAll('.admin-error').forEach((error) => error.remove());

        const summaryIndex = newGalleryItem.querySelector('[data-gallery-summary-index]');
        if (summaryIndex) summaryIndex.textContent = `Image ${galleryItems.length + 1}`;

        draftGalleryItem = newGalleryItem;
        galleryDialogFields.replaceChildren(newGalleryItem);
        galleryDialog.showModal();
        newGalleryItem.querySelector('[name$="[alt]"]')?.focus();
    });

    const draftHasGalleryContent = () => [...draftGalleryItem.querySelectorAll('input, textarea, select')].some((element) => {
        if (element.type === 'file') return element.files?.length > 0;

        return element.value.trim() !== '';
    });

    saveGalleryButton?.addEventListener('click', () => {
        if (!(galleryDialogForm instanceof HTMLFormElement)
            || !(galleryEditorForm instanceof HTMLFormElement)
            || !draftGalleryItem) {
            return;
        }

        if (draftHasGalleryContent()) {
            if (!galleryDialogForm.reportValidity()) return;

            galleryList.appendChild(draftGalleryItem);
            draftGalleryItem = null;
            renumberGalleryItems();
        } else {
            clearDraftImageUrls(draftGalleryItem);
            draftGalleryItem.remove();
            draftGalleryItem = null;
        }

        galleryDialog?.close();
        galleryEditorForm.requestSubmit();
    });

    galleryDialog?.querySelectorAll('[data-gallery-dialog-cancel]').forEach((button) => {
        button.addEventListener('click', () => galleryDialog.close());
    });

    galleryDialog?.addEventListener('click', (event) => {
        if (event.target === galleryDialog) galleryDialog.close();
    });

    galleryDialog?.addEventListener('close', () => {
        if (!draftGalleryItem) return;

        clearDraftImageUrls(draftGalleryItem);
        draftGalleryItem.remove();
        draftGalleryItem = null;
    });

    const setGalleryImage = (galleryItem, fileInput, file) => {
        const status = galleryItem.querySelector('[data-gallery-upload-status]');
        setAdminImageFile(fileInput, file, status, (selectedFile) => showGalleryImage(galleryItem, selectedFile));
    };

    const galleryInteractionRoots = [galleryList, galleryDialogForm].filter(Boolean);
    galleryInteractionRoots.forEach((root) => {
        root.addEventListener('change', (event) => {
            if (!event.target.matches('[data-gallery-image-input]') || !event.target.files?.[0]) return;

            const galleryItem = event.target.closest('[data-gallery-item]');
            if (galleryItem) setGalleryImage(galleryItem, event.target, event.target.files[0]);
        });

        root.addEventListener('dragover', (event) => {
            const dropzone = event.target.closest('[data-gallery-dropzone]');
            if (!dropzone) return;

            event.preventDefault();
            event.dataTransfer.dropEffect = 'copy';
            dropzone.classList.add('is-dragging');
        });

        root.addEventListener('dragleave', (event) => {
            event.target.closest('[data-gallery-dropzone]')?.classList.remove('is-dragging');
        });

        root.addEventListener('drop', (event) => {
            const dropzone = event.target.closest('[data-gallery-dropzone]');
            if (!dropzone) return;

            event.preventDefault();
            dropzone.classList.remove('is-dragging');

            const file = [...event.dataTransfer.files].find((item) => item.type.startsWith('image/'));
            const galleryItem = dropzone.closest('[data-gallery-item]');
            const fileInput = dropzone.querySelector('[data-gallery-image-input]');
            if (file && galleryItem && fileInput) setGalleryImage(galleryItem, fileInput, file);
        });
    });
}

const heroCarousel = document.querySelector('[data-hero-carousel]');

if (heroCarousel) {
    const heroSlides = [...heroCarousel.querySelectorAll('.hero__slide')];

    if (heroSlides.length > 1) {
        let activeHeroSlide = 0;

        window.setInterval(() => {
            heroSlides[activeHeroSlide].classList.remove('is-active');
            activeHeroSlide = (activeHeroSlide + 1) % heroSlides.length;
            heroSlides[activeHeroSlide].classList.add('is-active');
        }, 6000);
    }
}

let previousScrollY = window.scrollY;
let previousScrollDirection = 0;
let scrollDirectionDistance = 0;

const updateHeader = () => {
    const currentScrollY = window.scrollY;
    const delta = currentScrollY - previousScrollY;
    const direction = Math.sign(delta);

    if (header) {
        if (currentScrollY < 96 || header.contains(document.activeElement)) {
            header.classList.remove('is-contact-bar-hidden');
            scrollDirectionDistance = 0;
            previousScrollDirection = 0;
        } else if (direction !== 0) {
            if (direction !== previousScrollDirection) scrollDirectionDistance = 0;
            scrollDirectionDistance += Math.abs(delta);
            previousScrollDirection = direction;

            if (scrollDirectionDistance >= (direction > 0 ? 12 : 8)) {
                header.classList.toggle('is-contact-bar-hidden', direction > 0);
            }
        }

        header.classList.toggle('is-scrolled', currentScrollY > 24);
    }

    previousScrollY = currentScrollY;
};

if (header && window.scrollY >= 96) {
    header.classList.add('is-contact-bar-hidden');
}

updateHeader();
window.addEventListener('scroll', updateHeader, { passive: true });

if (menuToggle && navigation) {
    const closeMenu = () => {
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.setAttribute('aria-label', 'Open navigation');
        navigation.classList.remove('is-open');
    };

    menuToggle.addEventListener('click', () => {
        const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Open navigation' : 'Close navigation');
        navigation.classList.toggle('is-open', !isOpen);
    });

    navigation.addEventListener('click', (event) => {
        if (event.target.closest('a')) closeMenu();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeMenu();
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 680) closeMenu();
    });
}

const preview = document.querySelector('[data-image-preview]');
const previewImage = document.querySelector('[data-preview-img]');
const closePreview = document.querySelector('[data-image-close]');

if (preview && previewImage && closePreview) {
    document.querySelectorAll('[data-gallery-image]').forEach((item) => {
        item.addEventListener('click', () => {
            previewImage.src = item.dataset.galleryImage;
            previewImage.alt = item.dataset.galleryAlt || '';
            preview.showModal();
            closePreview.focus();
        });
    });

    closePreview.addEventListener('click', () => preview.close());
    preview.addEventListener('close', () => previewImage.removeAttribute('src'));
    preview.addEventListener('click', (event) => {
        if (event.target === preview) preview.close();
    });
}

const revealItems = document.querySelectorAll('.reveal');

if ('IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12 });

    revealItems.forEach((item) => revealObserver.observe(item));
} else {
    revealItems.forEach((item) => item.classList.add('is-visible'));
}

const adminShell = document.querySelector('[data-admin-shell]');
const adminMenuToggle = document.querySelector('[data-admin-menu-toggle]');
const adminBackdrop = document.querySelector('[data-admin-backdrop]');
const adminNavigation = document.querySelector('[data-admin-nav]');

if (adminShell && adminMenuToggle && adminBackdrop) {
    const closeAdminMenu = () => {
        adminShell.classList.remove('is-menu-open');
        adminMenuToggle.setAttribute('aria-expanded', 'false');
        adminMenuToggle.setAttribute('aria-label', 'Open admin navigation');
    };

    adminMenuToggle.addEventListener('click', () => {
        const isOpen = adminMenuToggle.getAttribute('aria-expanded') === 'true';

        if (window.innerWidth <= 680) {
            adminShell.classList.toggle('is-menu-open', !isOpen);
        } else {
            adminShell.classList.toggle('is-sidebar-collapsed', !isOpen);
            adminShell.classList.remove('is-menu-open');
        }

        adminMenuToggle.setAttribute('aria-expanded', String(!isOpen));
        adminMenuToggle.setAttribute('aria-label', isOpen ? 'Open admin navigation' : 'Close admin navigation');
    });

    adminBackdrop.addEventListener('click', closeAdminMenu);
    adminNavigation?.addEventListener('click', (event) => {
        if (event.target.closest('a')) closeAdminMenu();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeAdminMenu();
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth <= 680) {
            adminShell.classList.remove('is-sidebar-collapsed');
        }
    });
}

const logoutForm = document.querySelector('[data-admin-logout]');
const logoutDialog = document.querySelector('[data-logout-dialog]');
const logoutCancel = document.querySelector('[data-logout-cancel]');
const logoutConfirm = document.querySelector('[data-logout-confirm]');
logoutForm?.addEventListener('submit', (event) => {
    event.preventDefault();

    if (logoutDialog instanceof HTMLDialogElement) {
        logoutDialog.showModal();
    }
});

logoutCancel?.addEventListener('click', () => logoutDialog?.close());
logoutConfirm?.addEventListener('click', () => logoutForm?.submit());
logoutDialog?.addEventListener('click', (event) => {
    if (event.target === logoutDialog) logoutDialog.close();
});

document.querySelectorAll('[data-password-toggle]').forEach((passwordToggle) => {
    const inputId = passwordToggle.getAttribute('aria-controls');
    const passwordInput = inputId ? document.getElementById(inputId) : null;

    passwordToggle.addEventListener('click', () => {
        if (!(passwordInput instanceof HTMLInputElement)) return;

        const shouldShow = passwordInput.type === 'password';
        passwordInput.type = shouldShow ? 'text' : 'password';
        passwordToggle.setAttribute('aria-expanded', String(shouldShow));
        passwordToggle.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');
        passwordToggle.classList.toggle('is-visible', shouldShow);

        const label = passwordToggle.querySelector('[data-password-toggle-label]');
        if (label) label.textContent = shouldShow ? 'Hide' : 'View';
    });
});

document.querySelectorAll('[data-contact-message-toggle]').forEach((toggle) => {
    const messageId = toggle.getAttribute('aria-controls');
    const message = messageId ? document.getElementById(messageId) : null;

    if (!(message instanceof HTMLElement)) return;

    toggle.addEventListener('click', (event) => {
        event.preventDefault();
        const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!isExpanded));
        message.classList.toggle('is-expanded', !isExpanded);
        toggle.textContent = isExpanded ? 'See more...' : 'See less';
    });
});

document.querySelectorAll('[data-booking-delete]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const reference = form.getAttribute('data-booking-reference');
        const message = reference
            ? `Permanently delete booking ${reference}? This cannot be undone.`
            : 'Permanently delete this booking? This cannot be undone.';

        if (!window.confirm(message)) event.preventDefault();
    });
});

document.querySelector('[data-booking-print]')?.addEventListener('click', () => window.print());

const adminClock = document.querySelector('[data-admin-clock]');

if (adminClock) {
    const clockFormatter = new Intl.DateTimeFormat(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });
    const updateAdminClock = () => {
        const now = new Date();
        adminClock.textContent = clockFormatter.format(now);
        adminClock.dateTime = now.toISOString();
    };

    updateAdminClock();
    window.setInterval(updateAdminClock, 1000);
}

const fullscreenToggle = document.querySelector('[data-fullscreen-toggle]');
const fullscreenStatus = document.querySelector('[data-fullscreen-status]');

if (fullscreenToggle) {
    const updateFullscreenButton = () => {
        const isFullscreen = Boolean(document.fullscreenElement);
        const label = isFullscreen ? 'Exit full screen' : 'Enter full screen';
        fullscreenToggle.setAttribute('aria-label', label);
        fullscreenToggle.setAttribute('title', label);
    };

    fullscreenToggle.addEventListener('click', async () => {
        if (!document.fullscreenEnabled) {
            fullscreenStatus.textContent = 'Full screen is unavailable in this browser.';
            return;
        }

        try {
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                await document.documentElement.requestFullscreen();
            }
            fullscreenStatus.textContent = '';
        } catch {
            fullscreenStatus.textContent = 'Unable to change full-screen mode.';
        }
    });

    document.addEventListener('fullscreenchange', updateFullscreenButton);
    updateFullscreenButton();
}

const bookingCheckIn = document.querySelector('#check_in');
const bookingCheckOut = document.querySelector('#check_out');
const bookingTotal = document.querySelector('[data-booking-total]');
const nightlyPrice = document.querySelector('[data-nightly-rate]');

const updateBookingTotal = () => {
    if (!bookingCheckIn || !bookingCheckOut || !bookingTotal || !nightlyPrice) {
        return;
    }

    const checkIn = bookingCheckIn.valueAsNumber;
    const checkOut = bookingCheckOut.valueAsNumber;

    if (!Number.isFinite(checkIn) || !Number.isFinite(checkOut) || checkOut <= checkIn) {
        bookingTotal.querySelector('strong').textContent = 'Choose valid dates';
        return;
    }

    const millisecondsPerDay = 24 * 60 * 60 * 1000;
    const nights = Math.round((checkOut - checkIn) / millisecondsPerDay);
    const nightlyRate = Number(nightlyPrice.dataset.nightlyRate);
    const total = nights * nightlyRate;

    bookingTotal.querySelector('strong').textContent =
        `Rs ${total.toLocaleString('en-IN')} · ${nights} ${nights === 1 ? 'night' : 'nights'}`;
};

bookingCheckIn?.addEventListener('change', () => {
    if (bookingCheckIn.value) {
        const nextDay = new Date(`${bookingCheckIn.value}T00:00:00`);
        nextDay.setDate(nextDay.getDate() + 1);
        bookingCheckOut.min = nextDay.toISOString().slice(0, 10);
    }
    updateBookingTotal();
});
bookingCheckOut?.addEventListener('change', updateBookingTotal);
updateBookingTotal();

document.querySelectorAll('[data-settings-image]').forEach((input) => {
    input.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) return;

        const preview = input.closest('.admin-settings-image')?.querySelector('[data-settings-image-preview]');
        if (preview) {
            if (preview.src.startsWith('blob:')) URL.revokeObjectURL(preview.src);
            preview.src = URL.createObjectURL(file);
            return;
        }

        const placeholder = input.closest('.admin-settings-image')?.querySelector('[data-settings-image-placeholder]');
        if (placeholder) {
            const image = document.createElement('img');
            image.alt = `Preview of ${input.labels?.[0]?.textContent?.trim() || 'selected image'}`;
            image.dataset.settingsImagePreview = '';
            image.src = URL.createObjectURL(file);
            placeholder.replaceWith(image);
        }
    });
});

document.querySelectorAll('.admin-settings-color input[type="color"]').forEach((input) => {
    input.addEventListener('input', () => {
        const value = input.closest('.admin-settings-color')?.querySelector('span');
        if (value) value.textContent = input.value.toUpperCase();
    });
});

document.querySelectorAll('[data-settings-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        let message = form.dataset.settingsConfirm;
        const maintenanceMode = form.querySelector('#setting-maintenance_mode');
        if (maintenanceMode) {
            message = maintenanceMode.value === '1'
                ? 'Enable maintenance mode? Public pages will show a maintenance notice, while admin pages remain available.'
                : 'Save system settings and disable maintenance mode?';
        }

        if (!window.confirm(message)) event.preventDefault();
    });
});

if (bookingCheckIn && bookingCheckOut) {
    const minimumNights = Number(bookingCheckIn.dataset.minimumNights || 1);
    bookingCheckIn.addEventListener('change', () => {
        if (!bookingCheckIn.value) return;

        const earliestCheckOut = new Date(`${bookingCheckIn.value}T00:00:00`);
        earliestCheckOut.setDate(earliestCheckOut.getDate() + minimumNights);
        bookingCheckOut.min = earliestCheckOut.toISOString().slice(0, 10);
    });
}
