// Activity Popup Functionality
document.addEventListener('DOMContentLoaded', () => {
    // Get all activity items and popup elements
    const activityItems = document.querySelectorAll('.activity-item');
    const popups = document.querySelectorAll('.popup-overlay');
    const closeButtons = document.querySelectorAll('.close-popup');

    // Add click event to each activity item
    activityItems.forEach(item => {
        item.addEventListener('click', (e) => {
            e.preventDefault();
            const activityId = item.getAttribute('data-activity');
            const popup = document.getElementById(`popup${activityId}`);
            popup.classList.add('active');
            document.body.style.overflow = 'hidden'; // Prevent scrolling when popup is open
        });
    });

    // Add click event to close buttons
    closeButtons.forEach(button => {
        button.addEventListener('click', () => {
            const popup = button.closest('.popup-overlay');
            popup.classList.remove('active');
            document.body.style.overflow = ''; // Restore scrolling
        });
    });

    // Close popup when clicking outside content
    popups.forEach(popup => {
        popup.addEventListener('click', (e) => {
            if (e.target === popup) {
                popup.classList.remove('active');
                document.body.style.overflow = ''; // Restore scrolling
            }
        });
    });

    // Close popup with Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const activePopup = document.querySelector('.popup-overlay.active');
            if (activePopup) {
                activePopup.classList.remove('active');
                document.body.style.overflow = ''; // Restore scrolling
            }
        }
    });

    // Load existing projects from Firestore
    async function loadProjects() {
        try {
            const snapshot = await db.collection('projects').get();
            snapshot.forEach(doc => {
                const data = doc.data();
                const galleryItem = createGalleryItem(data.imageUrl, data.title, data.description, doc.id);
                const galleryId = data.galleryId || 'gallery1'; // Default to gallery1 if not specified
                const gallery = document.getElementById(galleryId);
                if (gallery) {
                    gallery.insertBefore(galleryItem, gallery.firstChild);
                }
            });
        } catch (error) {
            console.error('Error loading projects:', error);
        }
    }

    // Call loadProjects when the page loads
    loadProjects();

    // Handle file inputs with Firebase Storage
    const fileInputs = document.querySelectorAll('.file-input');
    fileInputs.forEach(input => {
        input.addEventListener('change', async function(e) {
            const file = e.target.files[0];
            if (file) {
                try {
                    const galleryId = this.id.replace('project-image', 'gallery');
                    
                    // Upload image to Firebase Storage
                    const storageRef = storage.ref();
                    const fileRef = storageRef.child(`projects/${Date.now()}_${file.name}`);
                    await fileRef.put(file);
                    const imageUrl = await fileRef.getDownloadURL();

                    // Save project data to Firestore
                    const projectData = {
                        title: file.name.replace(/\.[^/.]+$/, ""),
                        imageUrl: imageUrl,
                        description: 'Click to add description',
                        galleryId: galleryId,
                        timestamp: firebase.firestore.FieldValue.serverTimestamp()
                    };

                    const docRef = await db.collection('projects').add(projectData);

                    // Create and display gallery item
                    const newItem = createGalleryItem(imageUrl, projectData.title, projectData.description, docRef.id);
                    const gallery = document.getElementById(galleryId);
                    gallery.insertBefore(newItem, gallery.firstChild);

                } catch (error) {
                    console.error('Error uploading file:', error);
                    alert('Error uploading file. Please try again.');
                }

                this.value = ''; // Reset input
            }
        });
    });

    // Updated createGalleryItem function
    function createGalleryItem(imgSrc, title, description = 'Click to add description', docId) {
        const item = document.createElement('div');
        item.className = 'gallery-item new';
        item.dataset.docId = docId;
        
        const actions = document.createElement('div');
        actions.className = 'item-actions';
        
        const editBtn = document.createElement('button');
        editBtn.className = 'item-action-btn edit-btn';
        editBtn.innerHTML = '<i class="bx bx-edit"></i>';
        editBtn.addEventListener('click', () => openEditModal(item));
        
        const deleteBtn = document.createElement('button');
        deleteBtn.className = 'item-action-btn delete-btn';
        deleteBtn.innerHTML = '<i class="bx bx-trash"></i>';
        deleteBtn.addEventListener('click', () => deleteItem(item));
        
        actions.appendChild(editBtn);
        actions.appendChild(deleteBtn);
        
        const img = document.createElement('img');
        img.src = imgSrc;
        img.alt = title;

        const caption = document.createElement('div');
        caption.className = 'gallery-caption';
        
        const h3 = document.createElement('h3');
        h3.textContent = title;
        
        const p = document.createElement('p');
        p.textContent = description;
        p.contentEditable = true;
        p.addEventListener('blur', async function() {
            const docId = item.dataset.docId;
            try {
                await db.collection('projects').doc(docId).update({
                    description: this.textContent
                });
            } catch (error) {
                console.error('Error updating description:', error);
            }
        });

        caption.appendChild(h3);
        caption.appendChild(p);
        item.appendChild(actions);
        item.appendChild(img);
        item.appendChild(caption);

        setTimeout(() => {
            item.classList.remove('new');
        }, 300);

        return item;
    }

    // Updated openEditModal function
    async function openEditModal(item) {
        const docId = item.dataset.docId;
        const title = item.querySelector('h3').textContent;
        const description = item.querySelector('p').textContent;
        const img = item.querySelector('img');
        
        const titleInput = document.getElementById('edit-title');
        const descriptionInput = document.getElementById('edit-description');
        
        titleInput.value = title;
        descriptionInput.value = description === 'Click to add description' ? '' : description;
        
        const form = editModal.querySelector('form');
        form.onsubmit = async (e) => {
            e.preventDefault();
            
            const newTitle = titleInput.value;
            const newDescription = descriptionInput.value;
            const imageFile = document.getElementById('edit-image').files[0];
            
            try {
                let updateData = {
                    title: newTitle,
                    description: newDescription
                };

                if (imageFile) {
                    // Upload new image
                    const storageRef = storage.ref();
                    const fileRef = storageRef.child(`projects/${Date.now()}_${imageFile.name}`);
                    await fileRef.put(imageFile);
                    const imageUrl = await fileRef.getDownloadURL();
                    
                    // Delete old image if it exists
                    const oldImageUrl = img.src;
                    if (oldImageUrl.includes('firebase')) {
                        const oldImageRef = storage.refFromURL(oldImageUrl);
                        await oldImageRef.delete();
                    }
                    
                    updateData.imageUrl = imageUrl;
                    img.src = imageUrl;
                }

                // Update Firestore
                await db.collection('projects').doc(docId).update(updateData);
                
                // Update UI
                item.querySelector('h3').textContent = newTitle;
                item.querySelector('p').textContent = newDescription;
                
                closeEditModal();
            } catch (error) {
                console.error('Error updating project:', error);
                alert('Error updating project. Please try again.');
            }
        };
        
        editModal.classList.add('active');
    }

    // Updated deleteItem function
    async function deleteItem(item) {
        if (confirm('Are you sure you want to delete this project?')) {
            const docId = item.dataset.docId;
            const imageUrl = item.querySelector('img').src;

            try {
                // Delete from Firestore
                await db.collection('projects').doc(docId).delete();

                // Delete image from Storage if it exists
                if (imageUrl.includes('firebase')) {
                    const imageRef = storage.refFromURL(imageUrl);
                    await imageRef.delete();
                }

                // Remove from UI with animation
                item.style.animation = 'fadeOutScale 0.3s ease-out forwards';
                setTimeout(() => {
                    item.remove();
                }, 300);
            } catch (error) {
                console.error('Error deleting project:', error);
                alert('Error deleting project. Please try again.');
            }
        }
    }

    // Create edit modal
    const editModal = document.createElement('div');
    editModal.className = 'edit-overlay';
    editModal.innerHTML = `
        <div class="edit-content">
            <h3>Edit Project</h3>
            <form class="edit-form">
                <div class="edit-input-group">
                    <label for="edit-title">Project Title</label>
                    <input type="text" id="edit-title" required>
                </div>
                <div class="edit-input-group">
                    <label for="edit-description">Description</label>
                    <textarea id="edit-description" required></textarea>
                </div>
                <div class="edit-input-group">
                    <label for="edit-image">Change Image</label>
                    <input type="file" id="edit-image" accept="image/*">
                </div>
                <div class="edit-actions">
                    <button type="button" class="edit-btn cancel">Cancel</button>
                    <button type="submit" class="edit-btn save">Save Changes</button>
                </div>
            </form>
        </div>
    `;
    document.body.appendChild(editModal);

    // Function to close edit modal
    function closeEditModal() {
        editModal.classList.remove('active');
        document.getElementById('edit-image').value = '';
    }

    // Add event listener to cancel button
    editModal.querySelector('.cancel').addEventListener('click', closeEditModal);

    // Add fadeout animation
    const style = document.createElement('style');
    style.textContent = `
        @keyframes fadeOutScale {
            to {
                opacity: 0;
                transform: scale(0.8);
            }
        }
    `;
    document.head.appendChild(style);
});

// Add Project Popup Functions
function showAddProjectForm(categoryId) {
    const popup = document.getElementById(`addProjectPopup${categoryId}`);
    popup.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    // Add animation class to popup content
    const popupContent = popup.querySelector('.add-project-popup-content');
    popupContent.style.opacity = '0';
    popupContent.style.transform = 'translateY(-100px)';
    
    // Trigger animation after a small delay
    setTimeout(() => {
        popupContent.style.opacity = '1';
        popupContent.style.transform = 'translateY(0)';
    }, 10);
}

function hideAddProjectForm(categoryId) {
    const popup = document.getElementById(`addProjectPopup${categoryId}`);
    const popupContent = popup.querySelector('.add-project-popup-content');
    
    // Animate out
    popupContent.style.opacity = '0';
    popupContent.style.transform = 'translateY(-100px)';
    
    // Hide popup after animation
    setTimeout(() => {
        popup.style.display = 'none';
        document.body.style.overflow = 'auto';
        
        // Reset form
        const form = popup.querySelector('form');
        if (form) form.reset();
        
        // Reset file name display
        const fileName = popup.querySelector('.file-name');
        if (fileName) fileName.textContent = 'No file chosen';
    }, 300);
}

// Handle file input change with preview
document.addEventListener('DOMContentLoaded', function() {
    const fileInputs = document.querySelectorAll('.file-upload-input');
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const fileName = this.files[0] ? this.files[0].name : 'No file chosen';
            const fileNameElement = document.getElementById(`fileName${this.id.replace('project_image', '')}`);
            if (fileNameElement) {
                fileNameElement.textContent = fileName;
            }
        });
    });
});

// Close popup when clicking outside
window.addEventListener('click', function(event) {
    const popups = document.querySelectorAll('.add-project-popup');
    popups.forEach(popup => {
        if (event.target === popup) {
            const categoryId = popup.id.replace('addProjectPopup', '');
            hideAddProjectForm(categoryId);
        }
    });
});

// Prevent popup from closing when clicking inside the form
document.querySelectorAll('.add-project-popup-content').forEach(content => {
    content.addEventListener('click', function(event) {
        event.stopPropagation();
    });
});

// Close popup with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        const activePopup = document.querySelector('.add-project-popup[style*="display: flex"]');
        if (activePopup) {
            const categoryId = activePopup.id.replace('addProjectPopup', '');
            hideAddProjectForm(categoryId);
        }
    }
});

// Edit Project Functions
function showEditProjectForm(categoryId, projectId, title, description, imageUrl) {
    const popup = document.getElementById(`editProjectPopup${categoryId}`);
    popup.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    // Fill form with current project data
    document.getElementById(`edit_project_id${categoryId}`).value = projectId;
    document.getElementById(`edit_title${categoryId}`).value = title;
    document.getElementById(`edit_description${categoryId}`).value = description;
    document.getElementById(`current_image${categoryId}`).src = imageUrl;
    
    // Reset file input
    document.getElementById(`edit_project_image${categoryId}`).value = '';
    document.getElementById(`editFileName${categoryId}`).textContent = 'No file chosen';
    
    // Add animation
    const popupContent = popup.querySelector('.add-project-popup-content');
    popupContent.style.opacity = '0';
    popupContent.style.transform = 'translateY(-100px)';
    
    setTimeout(() => {
        popupContent.style.opacity = '1';
        popupContent.style.transform = 'translateY(0)';
    }, 10);
}

function hideEditProjectForm(categoryId) {
    const popup = document.getElementById(`editProjectPopup${categoryId}`);
    const popupContent = popup.querySelector('.add-project-popup-content');
    
    // Animate out
    popupContent.style.opacity = '0';
    popupContent.style.transform = 'translateY(-100px)';
    
    setTimeout(() => {
        popup.style.display = 'none';
        document.body.style.overflow = 'auto';
        
        // Reset form
        const form = popup.querySelector('form');
        if (form) form.reset();
    }, 300);
}

// Delete Project Functions
function showDeleteConfirmation(categoryId, projectId) {
    const popup = document.getElementById(`deleteConfirmPopup${categoryId}`);
    document.getElementById(`delete_project_id${categoryId}`).value = projectId;
    
    popup.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    
    const popupContent = popup.querySelector('.delete-popup-content');
    popupContent.style.opacity = '0';
    popupContent.style.transform = 'translateY(-100px)';
    
    setTimeout(() => {
        popupContent.style.opacity = '1';
        popupContent.style.transform = 'translateY(0)';
    }, 10);
}

function hideDeleteConfirmation(categoryId) {
    const popup = document.getElementById(`deleteConfirmPopup${categoryId}`);
    const popupContent = popup.querySelector('.delete-popup-content');
    
    popupContent.style.opacity = '0';
    popupContent.style.transform = 'translateY(-100px)';
    
    setTimeout(() => {
        popup.style.display = 'none';
        document.body.style.overflow = 'auto';
    }, 300);
}

// Update the click handlers for edit and delete buttons
document.addEventListener('DOMContentLoaded', function() {
    // Handle file input change for edit form
    const editFileInputs = document.querySelectorAll('.edit-project-popup .file-upload-input');
    editFileInputs.forEach(input => {
        input.addEventListener('change', function() {
            const fileName = this.files[0] ? this.files[0].name : 'No file chosen';
            const fileNameElement = document.getElementById(`editFileName${this.id.replace('edit_project_image', '')}`);
            if (fileNameElement) {
                fileNameElement.textContent = fileName;
            }
        });
    });

    // Close popups when clicking outside
    document.querySelectorAll('.edit-project-popup, .delete-confirmation-popup').forEach(popup => {
        popup.addEventListener('click', function(event) {
            if (event.target === this) {
                const categoryId = this.id.replace(/^(editProjectPopup|deleteConfirmPopup)/, '');
                if (this.classList.contains('edit-project-popup')) {
                    hideEditProjectForm(categoryId);
                } else {
                    hideDeleteConfirmation(categoryId);
                }
            }
        });
    });

    // Close popups with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const activeEditPopup = document.querySelector('.edit-project-popup[style*="display: flex"]');
            const activeDeletePopup = document.querySelector('.delete-confirmation-popup[style*="display: flex"]');
            
            if (activeEditPopup) {
                const categoryId = activeEditPopup.id.replace('editProjectPopup', '');
                hideEditProjectForm(categoryId);
            }
            if (activeDeletePopup) {
                const categoryId = activeDeletePopup.id.replace('deleteConfirmPopup', '');
                hideDeleteConfirmation(categoryId);
            }
        }
    });
});

// Image View Functions
function showImageView(imageUrl, title) {
    const popup = document.getElementById('imageViewPopup');
    const image = document.getElementById('fullSizeImage');
    
    image.src = imageUrl;
    image.alt = title;
    popup.classList.add('active');
    
    // Close on escape key
    document.addEventListener('keydown', closeOnEscape);
    
    // Close on click outside
    popup.addEventListener('click', function(e) {
        if (e.target === popup) {
            hideImageView();
        }
    });
}

function hideImageView() {
    const popup = document.getElementById('imageViewPopup');
    popup.classList.remove('active');
    document.removeEventListener('keydown', closeOnEscape);
}

function closeOnEscape(e) {
    if (e.key === 'Escape') {
        hideImageView();
    }
}

// Thoughts form character counter and interactions
document.addEventListener('DOMContentLoaded', function() {
    const thoughtTextarea = document.getElementById('thought');
    const nameInput = document.getElementById('name');
    const charCounter = document.querySelector('.char-counter span');
    const thoughtForm = document.querySelector('.message-form form');
    const thoughtsList = document.querySelector('.thoughts-list');
    
    if (thoughtTextarea && charCounter) {
        thoughtTextarea.addEventListener('input', function() {
            const remaining = this.value.length;
            charCounter.textContent = remaining;
            
            // Change counter color based on remaining characters
            if (remaining >= 50) {
                charCounter.style.color = '#ff4444';
            } else {
                charCounter.style.color = '#00ffee';
            }
        });
    }

    // Form validation and submission
    if (thoughtForm) {
        thoughtForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const name = nameInput.value.trim();
            const thought = thoughtTextarea.value.trim();
            
            if (!name || !thought) {
                alert('Please fill in all fields');
                return;
            }
            
            if (thought.length > 60) {
                alert('Your thought must be 60 characters or less');
                return;
            }
            
            // Disable submit button and show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="bx bx-loader-alt bx-spin"></i> Sharing...';
            
            fetch('save_thought.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(() => {
                // Create and add new thought card
                const currentDate = new Date();
                const formattedDate = currentDate.toLocaleDateString('en-US', { 
                    month: 'short', 
                    day: 'numeric', 
                    year: 'numeric' 
                });
                
                const newThought = document.createElement('div');
                newThought.className = 'thought-card';
                newThought.innerHTML = `
                    <div class="thought-header">
                        <h3>${name}</h3>
                        <span class="thought-date">${formattedDate}</span>
                    </div>
                    <p>${thought}</p>
                    <form action="delete_thought.php" method="POST" class="delete-thought-form" onsubmit="return confirm('Are you sure you want to delete this thought?');">
                        <input type="hidden" name="thought_id" value="">
                        <button type="submit" class="delete-thought-btn">
                            <i class='bx bx-trash'></i>
                        </button>
                    </form>
                `;

                // Remove "no thoughts" message if it exists
                const noThoughts = thoughtsList.querySelector('.no-thoughts');
                if (noThoughts) {
                    noThoughts.remove();
                }

                // Add the new thought at the beginning of the list
                if (thoughtsList.firstChild) {
                    thoughtsList.insertBefore(newThought, thoughtsList.firstChild);
                } else {
                    thoughtsList.appendChild(newThought);
                }

                // Show success message
                const successAlert = document.createElement('div');
                successAlert.className = 'success-alert';
                successAlert.textContent = 'Your thought has been shared successfully!';
                thoughtsList.parentElement.insertBefore(successAlert, thoughtsList);

                // Auto-hide success message
                setTimeout(() => {
                    successAlert.style.opacity = '0';
                    setTimeout(() => successAlert.remove(), 300);
                }, 5000);

                // Reset form
                thoughtForm.reset();
                charCounter.textContent = '0';
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to share your thought. Please try again.');
            })
            .finally(() => {
                // Reset button state
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Share Your Thoughts';
            });
        });
    }

    // Auto-hide existing alerts after 5 seconds
    const alerts = document.querySelectorAll('.success-alert, .error-alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});

// Add this at the beginning of the file
document.addEventListener('DOMContentLoaded', function() {
    // Get all navigation links
    const navLinks = document.querySelectorAll('.navbar a');

    // Add click event listener to each link
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Remove active class from all links
            navLinks.forEach(l => l.classList.remove('active'));
            
            // Add active class to clicked link
            this.classList.add('active');
            
            // Add clicked class for animation
            this.classList.add('clicked');
            
            // Create sparkles
            createSparkles(e, this);
            
            // Remove clicked class after animation completes
            setTimeout(() => {
                this.classList.remove('clicked');
            }, 400);
        });

        // Add mousemove event for dynamic sparkle effect
        link.addEventListener('mousemove', (e) => {
            createSparkles(e, link);
        });
    });

    function createSparkles(e, element) {
        const rect = element.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;

        // Create 3 sparkles
        for (let i = 0; i < 3; i++) {
            const sparkle = document.createElement('span');
            sparkle.style.left = x + 'px';
            sparkle.style.top = y + 'px';
            
            // Add random offset
            const offset = 20;
            sparkle.style.setProperty('--offset-x', (Math.random() * offset - offset/2) + 'px');
            sparkle.style.setProperty('--offset-y', (Math.random() * offset - offset/2) + 'px');
            
            element.appendChild(sparkle);

            // Remove sparkle after animation
            setTimeout(() => sparkle.remove(), 1000);
        }
    }

    // Add active class to current section's nav link on scroll
    window.addEventListener('scroll', () => {
        let current = '';
        const sections = document.querySelectorAll('section');
        
        sections.forEach(section => {
            const sectionTop = section.offsetTop;
            const sectionHeight = section.clientHeight;
            if (scrollY >= (sectionTop - sectionHeight/3)) {
                current = section.getAttribute('id');
            }
        });

        navLinks.forEach(link => {
            link.classList.remove('active');
            if (link.getAttribute('href').substring(1) === current) {
                link.classList.add('active');
            }
        });
    });
});


