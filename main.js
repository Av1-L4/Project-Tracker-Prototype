document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-scroll chat to bottom
    const chatContainer = document.getElementById('chatContainer');
    if (chatContainer) {
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    // Handle file input display
    const fileInput = document.getElementById('fileInput');
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const fileName = document.getElementById('fileName');
            if (this.files.length > 0) {
                fileName.textContent = 'File: ' + this.files[0].name;
            } else {
                fileName.textContent = '';
            }
        });
    }

    // Send message via AJAX
    const messageForm = document.getElementById('messageForm');
    if (messageForm) {
        messageForm.addEventListener('submit', handleSendMessage);
    }

    // Create task form
    const createTaskForm = document.getElementById('createTaskForm');
    if (createTaskForm) {
        createTaskForm.addEventListener('submit', handleCreateTask);
    }

    // Complete task buttons
    document.querySelectorAll('.complete-task').forEach(button => {
        button.addEventListener('click', handleCompleteTask);
    });

    // User search for adding members
    const userSearch = document.getElementById('userSearch');
    if (userSearch) {
        userSearch.addEventListener('input', handleUserSearch);
    }

    // Edit task buttons
    document.querySelectorAll('.edit-task').forEach(button => {
        button.addEventListener('click', handleEditTask);
    });

    // Delete task buttons
    document.querySelectorAll('.delete-task').forEach(button => {
        button.addEventListener('click', handleDeleteTask);
    });

    // Project status change
    const projectStatusSelect = document.getElementById('projectStatus');
    if (projectStatusSelect) {
        projectStatusSelect.addEventListener('change', handleProjectStatusChange);
    }

    // Real-time chat polling (if on project page)
    if (window.location.pathname.includes('project.php')) {
        startChatPolling();
    }

    // Task filtering
    const taskFilter = document.getElementById('taskFilter');
    if (taskFilter) {
        taskFilter.addEventListener('change', handleTaskFilter);
    }
    // File upload handling
function setupFileUpload() {
    const attachFileBtn = document.getElementById('attachFileBtn');
    const fileInput = document.getElementById('fileInput');
    const filePreview = document.getElementById('filePreview');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');
    const removeFileBtn = document.getElementById('removeFileBtn');
    const messageInput = document.getElementById('messageInput');
    
    if (!attachFileBtn || !fileInput) return;
    
    // Click file input when button is clicked
    attachFileBtn.addEventListener('click', () => {
        fileInput.click();
    });
    
    // Handle file selection
    fileInput.addEventListener('change', function(e) {
        if (this.files.length > 0) {
            const file = this.files[0];
            
            // Validate file size (10MB max)
            const maxSize = 10 * 1024 * 1024; // 10MB in bytes
            if (file.size > maxSize) {
                showNotification('File is too large. Maximum size is 10MB.', 'error');
                this.value = '';
                return;
            }
            
            // Validate file type
            const allowedTypes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'text/plain',
                'image/jpeg',
                'image/jpg',
                'image/png',
                'application/zip',
                'application/x-rar-compressed'
            ];
            
            if (!allowedTypes.includes(file.type) && !file.type.startsWith('image/')) {
                showNotification('File type not allowed. Please upload PDF, DOC, TXT, Images, or ZIP files.', 'error');
                this.value = '';
                return;
            }
            
            // Show file preview
            fileName.textContent = file.name;
            fileSize.textContent = formatFileSize(file.size);
            filePreview.classList.remove('d-none');
            
            // Focus on message input for convenience
            if (messageInput) {
                messageInput.focus();
            }
        }
    });
    
    // Remove file
    if (removeFileBtn) {
        removeFileBtn.addEventListener('click', () => {
            fileInput.value = '';
            filePreview.classList.add('d-none');
        });
    }
}

// Format file size for display
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Update handleSendMessage to handle files
function handleSendMessage(e) {
    e.preventDefault();
    
    const form = this;
    const formData = new FormData(form);
    formData.append('action', 'send_message');
    
    // Check if there's a message or file
    const messageInput = document.getElementById('messageInput');
    const fileInput = document.getElementById('fileInput');
    
    if (!messageInput.value && (!fileInput || fileInput.files.length === 0)) {
        showNotification('Please enter a message or attach a file.', 'warning');
        return;
    }
    
    // Show loading state
    const submitBtn = form.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Sending...';
    submitBtn.disabled = true;
    
    fetch('ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        // Reset button
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
        
        if (data.success) {
            // Clear form
            if (messageInput) messageInput.value = '';
            
            // Clear file
            const fileInput = document.getElementById('fileInput');
            const filePreview = document.getElementById('filePreview');
            if (fileInput) fileInput.value = '';
            if (filePreview) filePreview.classList.add('d-none');
            
            // Add message to chat
            addMessageToChat(data.message || {content_type: 'file'}, true);
            
            showNotification('Message sent!', 'success');
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    })
    .catch(error => {
        // Reset button
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
        
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error');
    });
}

    // Function to add message to chat display
    function addMessageToChat(messageData, isSentByMe = true) {
        const chatContainer = document.getElementById('chatContainer');
        if (!chatContainer) return;
        
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${isSentByMe ? 'message-sent' : 'message-received'} fade-in`;
        
        const currentUser = document.body.dataset.userName || 'You';
        const senderName = isSentByMe ? currentUser : (messageData.fullname || 'Unknown');
        
        let messageContent = '';
        if (messageData.content_type === 'file') {
            messageContent = `
                <p class="mb-1">
                    <i class="bi bi-file-earmark me-1"></i>
                    <a href="${messageData.filepath || '#'}" download class="text-decoration-none">
                        ${messageData.fileorigname || 'File'}
                    </a>
                    ${messageData.filesize ? `<small class="d-block text-muted">(${formatFileSize(messageData.filesize)})</small>` : ''}
                </p>
            `;
        } else {
            messageContent = `<p class="mb-1">${escapeHtml(messageData.message || '')}</p>`;
        }
        
        messageDiv.innerHTML = `
            <small class="d-block fw-bold">${senderName}</small>
            ${messageContent}
            <small class="text-muted">Just now</small>
        `;
        
        chatContainer.appendChild(messageDiv);
        chatContainer.scrollTop = chatContainer.scrollHeight;
    }

    // Call setupFileUpload in your initialization
    document.addEventListener('DOMContentLoaded', function() {
        // ... other initializations ...
        setupFileUpload();
        
        // Update message form event listener
        const messageForm = document.getElementById('messageForm');
        if (messageForm) {
            messageForm.addEventListener('submit', handleSendMessage);
        }
    });

        // Date pickers initialization
        initializeDatePickers();

        // Form validation
        initializeFormValidation();

        // Notifications
        checkForNotifications();
    });

// ==================== MESSAGE HANDLING ====================
function handleSendMessage(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'send_message');
    
    fetch('ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const messageInput = document.getElementById('messageInput');
            if (messageInput) {
                messageInput.value = '';
            }
            
            const fileName = document.getElementById('fileName');
            if (fileName) {
                fileName.textContent = '';
            }
            
            // Add message to chat
            const chatContainer = document.getElementById('chatContainer');
            if (chatContainer && data.message) {
                const messageDiv = document.createElement('div');
                messageDiv.className = 'message message-sent';
                messageDiv.innerHTML = `
                    <small class="d-block fw-bold">You</small>
                    <p class="mb-1">${data.message.message || 'File sent'}</p>
                    <small class="text-muted">Just now</small>
                `;
                chatContainer.appendChild(messageDiv);
                chatContainer.scrollTop = chatContainer.scrollHeight;
            }
            
            showNotification('Message sent successfully!', 'success');
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error');
    });
}

// File upload handling
function setupFileUpload() {
    const attachFileBtn = document.getElementById('attachFileBtn');
    const fileInput = document.getElementById('fileInput');
    const filePreview = document.getElementById('filePreview');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');
    const removeFileBtn = document.getElementById('removeFileBtn');
    
    if (!attachFileBtn || !fileInput) return;
    
    // Click file input when button is clicked
    attachFileBtn.addEventListener('click', function(e) {
        e.preventDefault();
        fileInput.click();
    });
    
    // Handle file selection
    fileInput.addEventListener('change', function(e) {
        if (this.files.length > 0) {
            const file = this.files[0];
            
            // Validate file size (10MB max)
            const maxSize = 10 * 1024 * 1024; // 10MB in bytes
            if (file.size > maxSize) {
                showNotification('File is too large. Maximum size is 10MB.', 'error');
                this.value = '';
                return;
            }
            
            // Validate file type
            const allowedTypes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'text/plain',
                'image/jpeg',
                'image/jpg',
                'image/png',
                'application/zip',
                'application/x-rar-compressed'
            ];
            
            if (!allowedTypes.includes(file.type) && !file.type.startsWith('image/')) {
                showNotification('File type not allowed. Please upload PDF, DOC, TXT, Images, or ZIP files.', 'error');
                this.value = '';
                return;
            }
            
            // Show file preview
            if (fileName) fileName.textContent = file.name;
            if (fileSize) fileSize.textContent = formatFileSize(file.size);
            if (filePreview) filePreview.classList.remove('d-none');
        }
    });
    
    // Remove file
    if (removeFileBtn) {
        removeFileBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (fileInput) fileInput.value = '';
            if (filePreview) filePreview.classList.add('d-none');
            if (fileName) fileName.textContent = '';
            if (fileSize) fileSize.textContent = '0 KB';
        });
    }
}

// Format file size for display
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Initialize file upload when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    setupFileUpload();
    // ... other initializations
});

// ==================== TASK HANDLING ====================
function handleCreateTask(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'create_task');
    
    fetch('ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Task created successfully!', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error. Please try again.', 'error');
    });
}

function handleCompleteTask() {
    const taskId = this.dataset.taskId;
    const taskName = this.dataset.taskName || 'this task';
    
    if (confirm(`Mark "${taskName}" as completed?`)) {
        const formData = new FormData();
        formData.append('action', 'complete_task');
        formData.append('task_id', taskId);
        
        fetch('ajax_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Task marked as completed!', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showNotification('Error: ' + data.error, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Network error. Please try again.', 'error');
        });
    }
}

function handleEditTask() {
    const taskId = this.dataset.taskId;
    // In a full implementation, this would open a modal with task details
    showNotification('Edit feature coming soon!', 'info');
}

function handleDeleteTask() {
    const taskId = this.dataset.taskId;
    const taskName = this.dataset.taskName || 'this task';
    
    if (confirm(`Are you sure you want to delete "${taskName}"? This action cannot be undone.`)) {
        const formData = new FormData();
        formData.append('action', 'delete_task');
        formData.append('task_id', taskId);
        
        fetch('ajax_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Task deleted successfully!', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showNotification('Error: ' + data.error, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Network error. Please try again.', 'error');
        });
    }
}

// ==================== USER SEARCH AND MEMBER MANAGEMENT ====================
function handleUserSearch(e) {
    const query = this.value;
    const projId = document.querySelector('input[name="proj_id"]')?.value;
    
    if (!projId) {
        console.error('Project ID not found');
        return;
    }
    
    if (query.length < 2) {
        const resultsDiv = document.getElementById('userResults');
        if (resultsDiv) {
            resultsDiv.innerHTML = '';
        }
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'search_users');
    formData.append('query', query);
    formData.append('proj_id', projId);
    
    fetch('ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        const resultsDiv = document.getElementById('userResults');
        if (!resultsDiv) return;
        
        resultsDiv.innerHTML = '';
        
        if (data.length > 0) {
            data.forEach(user => {
                const userDiv = document.createElement('div');
                userDiv.className = 'd-flex justify-content-between align-items-center mb-2 p-2 border rounded';
                userDiv.innerHTML = `
                    <div>
                        <strong>${user.fullname}</strong><br>
                        <small class="text-muted">@${user.username}</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary add-member" 
                            data-user-id="${user.user_id}" data-user-name="${user.fullname}">
                        Add
                    </button>
                `;
                resultsDiv.appendChild(userDiv);
            });
            
            // Add event listeners to add buttons
            document.querySelectorAll('.add-member').forEach(button => {
                button.addEventListener('click', function() {
                    const userId = this.dataset.userId;
                    const userName = this.dataset.userName;
                    addMemberToProject(userId, userName);
                });
            });
        } else {
            resultsDiv.innerHTML = '<p class="text-muted">No users found</p>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error searching users', 'error');
    });
}

function addMemberToProject(userId, userName) {
    const projId = document.querySelector('input[name="proj_id"]')?.value;
    
    if (!projId) {
        showNotification('Project ID not found', 'error');
        return;
    }
    
    if (confirm(`Add ${userName} to the project?`)) {
        const formData = new FormData();
        formData.append('action', 'add_member');
        formData.append('proj_id', projId);
        formData.append('user_id', userId);
        
        fetch('ajax_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Member added successfully!', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showNotification('Error: ' + data.error, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Network error. Please try again.', 'error');
        });
    }
}

// ==================== PROJECT MANAGEMENT ====================
function handleProjectStatusChange(e) {
    const projectId = this.dataset.projectId;
    const newStatus = this.value;
    
    if (!projectId) {
        showNotification('Project ID not found', 'error');
        return;
    }
    
    if (confirm(`Change project status to "${newStatus}"?`)) {
        const formData = new FormData();
        formData.append('action', 'update_project_status');
        formData.append('project_id', projectId);
        formData.append('status', newStatus);
        
        fetch('ajax_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Project status updated!', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showNotification('Error: ' + data.error, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Network error. Please try again.', 'error');
        });
    } else {
        // Reset to original value if user cancels
        this.value = this.dataset.originalValue;
    }
}

// ==================== TASK FILTERING ====================
function handleTaskFilter(e) {
    const filterValue = this.value;
    const taskCards = document.querySelectorAll('.task-card');
    
    taskCards.forEach(card => {
        const taskStatus = card.dataset.status || card.querySelector('.badge')?.textContent.toLowerCase();
        
        if (filterValue === 'all' || taskStatus === filterValue) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

// ==================== REAL-TIME CHAT ====================
let chatPollingInterval;
let lastMessageId = 0;

function startChatPolling() {
    const projId = document.querySelector('input[name="proj_id"]')?.value;
    if (!projId) return;
    
    // Get last message ID on page load
    const messages = document.querySelectorAll('.message');
    if (messages.length > 0) {
        lastMessageId = parseInt(messages[messages.length - 1].dataset.messageId) || 0;
    }
    
    // Poll for new messages every 5 seconds
    chatPollingInterval = setInterval(() => {
        pollForNewMessages(projId);
    }, 5000);
}

function pollForNewMessages(projId) {
    const formData = new FormData();
    formData.append('action', 'get_new_messages');
    formData.append('proj_id', projId);
    formData.append('last_message_id', lastMessageId);
    
    fetch('ajax_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            return response.json();
        } else {
            return response.text().then(text => {
                throw new Error('Expected JSON, got: ' + text.substring(0, 100));
            });
        }
    })
    .then(data => {
        if (data.success && data.messages && data.messages.length > 0) {
            // Process messages...
        }
    })
    .catch(error => {
        console.error('Polling error:', error.message);
        // Optional: stop polling after too many errors
    });
}

// Helper function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function stopChatPolling() {
    if (chatPollingInterval) {
        clearInterval(chatPollingInterval);
    }
}

// ==================== UTILITY FUNCTIONS ====================
function initializeDatePickers() {
    // Initialize all date inputs
    document.querySelectorAll('input[type="date"], input[type="datetime-local"]').forEach(input => {
        if (!input.value) {
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            
            if (input.type === 'date') {
                input.value = `${year}-${month}-${day}`;
            } else if (input.type === 'datetime-local') {
                input.value = `${year}-${month}-${day}T${hours}:${minutes}`;
            }
        }
    });
}

function initializeFormValidation() {
    // Add Bootstrap validation to forms
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            
            form.classList.add('was-validated');
        }, false);
    });
}

function formatTime(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);
    const diffHours = Math.floor(diffMs / 3600000);
    
    if (diffMins < 1) {
        return 'Just now';
    } else if (diffMins < 60) {
        return `${diffMins}m ago`;
    } else if (diffHours < 24) {
        return `${diffHours}h ago`;
    } else {
        return date.toLocaleDateString();
    }
}

function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existingAlerts = document.querySelectorAll('.alert-dismissible.position-fixed');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create notification element
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = `
        top: 20px;
        right: 20px;
        z-index: 9999;
        min-width: 300px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    `;
    
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            const bsAlert = new bootstrap.Alert(alertDiv);
            bsAlert.close();
        }
    }, 5000);
}

function playNotificationSound() {
    const audio = new Audio('notification.mp3');
    audio.volume = 0.3;
    audio.play().catch(e => console.log('Audio play failed:', e));
}

function checkForNotifications() {
    // Check for overdue tasks
    const overdueTasks = document.querySelectorAll('[data-task-overdue="true"]');
    if (overdueTasks.length > 0 && !sessionStorage.getItem('overdueNotified')) {
        showNotification(`You have ${overdueTasks.length} overdue task(s)!`, 'warning');
        sessionStorage.setItem('overdueNotified', 'true');
    }
    
    // Check for upcoming deadlines (within 24 hours)
    const upcomingTasks = document.querySelectorAll('[data-task-upcoming="true"]');
    if (upcomingTasks.length > 0 && !sessionStorage.getItem('upcomingNotified')) {
        showNotification(`You have ${upcomingTasks.length} task(s) due soon!`, 'info');
        sessionStorage.setItem('upcomingNotified', 'true');
    }
}

// ==================== EVENT LISTENERS FOR DYNAMIC CONTENT ====================
// Use event delegation for dynamically added elements
document.addEventListener('click', function(e) {
    // Complete task buttons
    if (e.target.matches('.complete-task') || e.target.closest('.complete-task')) {
        const button = e.target.matches('.complete-task') ? e.target : e.target.closest('.complete-task');
        handleCompleteTask.call(button);
    }
    
    // Edit task buttons
    if (e.target.matches('.edit-task') || e.target.closest('.edit-task')) {
        const button = e.target.matches('.edit-task') ? e.target : e.target.closest('.edit-task');
        handleEditTask.call(button);
    }
    
    // Delete task buttons
    if (e.target.matches('.delete-task') || e.target.closest('.delete-task')) {
        const button = e.target.matches('.delete-task') ? e.target : e.target.closest('.delete-task');
        handleDeleteTask.call(button);
    }
    
    // Add member buttons
    if (e.target.matches('.add-member') || e.target.closest('.add-member')) {
        const button = e.target.matches('.add-member') ? e.target : e.target.closest('.add-member');
        const userId = button.dataset.userId;
        const userName = button.dataset.userName;
        addMemberToProject(userId, userName);
    }
});

// Clean up polling when leaving page
window.addEventListener('beforeunload', stopChatPolling);
window.addEventListener('pagehide', stopChatPolling);

// Initialize when DOM is fully loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

function init() {
    // Initialization code that runs on page load
    console.log('Project Management System initialized');
}