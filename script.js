// Global state management
let currentUser = null;
let isLoggedIn = false;
let currentEditingPost = null;
let currentEditingUser = null;

// Fake blog posts data
const blogPosts = [
    {
        id: 1,
        title: "Getting Started with Web Development",
        content: "Web development is an exciting field that combines creativity with technical skills. In this comprehensive guide, we'll explore the fundamentals of HTML, CSS, and JavaScript. Whether you're a complete beginner or looking to refresh your knowledge, this post will provide you with the essential building blocks for creating modern web applications. We'll cover semantic HTML structure, responsive CSS design principles, and interactive JavaScript functionality that brings websites to life.",
        author: "John Doe",
        date: "2024-01-15",
        status: "published"
    },
    {
        id: 2,
        title: "The Future of JavaScript Frameworks",
        content: "JavaScript frameworks continue to evolve at a rapid pace, with new tools and libraries emerging regularly. In this analysis, we examine the current landscape of popular frameworks like React, Vue, and Angular, while also looking at emerging technologies that might shape the future of web development. We'll discuss performance considerations, developer experience improvements, and the trend toward more lightweight, efficient solutions.",
        author: "Jane Smith",
        date: "2024-01-10",
        status: "published"
    },
    {
        id: 3,
        title: "CSS Grid vs Flexbox: When to Use Each",
        content: "Understanding when to use CSS Grid versus Flexbox is crucial for modern web layout design. Both are powerful tools, but they excel in different scenarios. CSS Grid is perfect for two-dimensional layouts where you need precise control over both rows and columns, while Flexbox shines in one-dimensional layouts and component-level design. This guide provides practical examples and decision-making frameworks to help you choose the right tool for your specific layout needs.",
        author: "Mike Johnson",
        date: "2024-01-08",
        status: "published"
    },
    {
        id: 4,
        title: "Building Responsive Web Applications",
        content: "Responsive design is no longer optional in today's multi-device world. This comprehensive tutorial covers mobile-first design principles, flexible grid systems, and media query strategies that ensure your applications work seamlessly across all screen sizes. We'll explore practical techniques for handling images, typography, and navigation in responsive layouts, along with performance optimization tips for mobile devices.",
        author: "Sarah Wilson",
        date: "2024-01-05",
        status: "published"
    },
    {
        id: 5,
        title: "Advanced JavaScript Patterns",
        content: "Take your JavaScript skills to the next level with advanced programming patterns and techniques. This in-depth exploration covers module patterns, closures, prototypal inheritance, and modern ES6+ features that can make your code more maintainable and efficient. We'll also discuss functional programming concepts, async/await patterns, and best practices for error handling in complex applications.",
        author: "David Brown",
        date: "2024-01-03",
        status: "draft"
    }
];

// Fake users data for authentication
const users = [
    {
        id: 1,
        name: "Admin User",
        email: "admin@blog.com",
        password: "admin123",
        role: "admin"
    },
    {
        id: 2,
        name: "John Doe",
        email: "john@example.com",
        password: "password123",
        role: "user"
    }
];

// DOM Content Loaded Event
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

// Initialize application
function initializeApp() {
    checkAuthState();
    setupEventListeners();
    loadPageContent();
}

// Check authentication state
function checkAuthState() {
    const savedUser = localStorage.getItem('currentUser');
    if (savedUser) {
        currentUser = JSON.parse(savedUser);
        isLoggedIn = true;
        updateNavigation();
    }
}

// Update navigation based on auth state
function updateNavigation() {
    const loginLink = document.getElementById('loginLink');
    const registerLink = document.getElementById('registerLink');
    const adminLink = document.getElementById('adminLink');
    const logoutBtn = document.getElementById('logoutBtn');

    if (isLoggedIn) {
        if (loginLink) loginLink.classList.add('hidden');
        if (registerLink) registerLink.classList.add('hidden');
        if (logoutBtn) logoutBtn.classList.remove('hidden');
        
        // Show admin link only for admin users
        if (currentUser && currentUser.role === 'admin' && adminLink) {
            adminLink.classList.remove('hidden');
        }
    } else {
        if (loginLink) loginLink.classList.remove('hidden');
        if (registerLink) registerLink.classList.remove('hidden');
        if (adminLink) adminLink.classList.add('hidden');
        if (logoutBtn) logoutBtn.classList.add('hidden');
    }
}

// Setup event listeners
function setupEventListeners() {
    // Logout functionality
    const logoutBtns = document.querySelectorAll('#logoutBtn');
    logoutBtns.forEach(btn => {
        btn.addEventListener('click', logout);
    });

    // Page-specific event listeners
    const currentPage = getCurrentPage();
    
    switch(currentPage) {
        case 'index':
            setupHomePageListeners();
            break;
        case 'login':
            setupLoginPageListeners();
            break;
        case 'register':
            setupRegisterPageListeners();
            break;
        case 'admin':
            setupAdminPageListeners();
            break;
    }
}

// Get current page name
function getCurrentPage() {
    const path = window.location.pathname;
    const page = path.split('/').pop().split('.')[0];
    return page || 'index';
}

// Load page-specific content
function loadPageContent() {
    const currentPage = getCurrentPage();
    
    switch(currentPage) {
        case 'index':
            loadBlogPosts();
            break;
        case 'admin':
            if (!isLoggedIn || currentUser.role !== 'admin') {
                window.location.href = 'login.html';
                return;
            }
            loadAdminContent();
            break;
    }
}

// HOME PAGE FUNCTIONALITY
function setupHomePageListeners() {
    // Modal functionality
    const modal = document.getElementById('postModal');
    const closeModal = document.getElementById('closeModal');
    
    if (closeModal) {
        closeModal.addEventListener('click', () => {
            modal.classList.add('hidden');
        });
    }
    
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.add('hidden');
            }
        });
    }
}

function loadBlogPosts() {
    const postsContainer = document.getElementById('postsContainer');
    if (!postsContainer) return;

    // Show loading state
    postsContainer.innerHTML = '<div style="text-align: center; padding: 2rem;">Loading posts...</div>';

    // Fetch posts from backend
    fetch('posts/get_posts.php?status=published&limit=20')
    .then(response => response.json())
    .then(data => {
        if (data.success && data.posts) {
            postsContainer.innerHTML = data.posts.map(post => `
                <div class="post-card">
                    <h4>${post.title}</h4>
                    <div class="post-meta">
                        By ${post.author} • ${formatDate(post.date)}
                    </div>
                    <p class="post-description">${truncateText(post.content, 150)}</p>
                    <button class="btn btn-primary" onclick="showPostDetails(${post.id})">Read More</button>
                </div>
            `).join('');
            
            // Store posts globally for modal display
            window.currentPosts = data.posts;
        } else {
            postsContainer.innerHTML = '<div style="text-align: center; padding: 2rem;">No posts available</div>';
        }
    })
    .catch(error => {
        console.error('Error loading posts:', error);
        postsContainer.innerHTML = '<div style="text-align: center; padding: 2rem;">Error loading posts</div>';
    });
}

function showPostDetails(postId) {
    const post = window.currentPosts?.find(p => p.id === postId);
    if (!post) return;

    const modal = document.getElementById('postModal');
    const modalContent = document.getElementById('modalContent');
    
    modalContent.innerHTML = `
        <h2>${post.title}</h2>
        <div class="post-meta" style="margin-bottom: 1.5rem;">
            By ${post.author} • ${formatDate(post.date)}
        </div>
        <div class="post-content">
            ${post.content.split('\n').map(paragraph => `<p>${paragraph}</p>`).join('')}
        </div>
    `;
    
    modal.classList.remove('hidden');
}

// LOGIN PAGE FUNCTIONALITY
function setupLoginPageListeners() {
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
}

function handleLogin(e) {
    e.preventDefault();
    
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value.trim();
    
    // Clear previous errors
    clearFormErrors();
    
    // Validate form
    let isValid = true;
    
    if (!email) {
        showFieldError('emailError', 'Email is required');
        isValid = false;
    } else if (!isValidEmail(email)) {
        showFieldError('emailError', 'Please enter a valid email address');
        isValid = false;
    }
    
    if (!password) {
        showFieldError('passwordError', 'Password is required');
        isValid = false;
    }
    
    if (!isValid) return;
    
    // Show loading state
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Signing In...';
    submitBtn.disabled = true;
    
    // Send login request to backend
    fetch('auth/login.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            email: email,
            password: password
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.user) {
            // Successful login
            currentUser = data.user;
            isLoggedIn = true;
            localStorage.setItem('currentUser', JSON.stringify(data.user));
            
            // Redirect based on user role
            if (data.user.role === 'admin') {
                window.location.href = 'admin.html';
            } else {
                window.location.href = 'index.html';
            }
        } else if (data.errors) {
            // Show field-specific errors
            Object.keys(data.errors).forEach(field => {
                showFieldError(field + 'Error', data.errors[field]);
            });
        } else {
            // Show general error
            showLoginError(data.error || 'Login failed. Please try again.');
        }
    })
    .catch(error => {
        console.error('Login error:', error);
        showLoginError('Login failed. Please check your connection and try again.');
    })
    .finally(() => {
        // Reset button state
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
}

function showLoginError(message) {
    const errorDiv = document.getElementById('loginError');
    const errorText = document.getElementById('loginErrorText');
    
    if (errorDiv && errorText) {
        errorText.textContent = message;
        errorDiv.classList.remove('hidden');
    }
}

// REGISTER PAGE FUNCTIONALITY
function setupRegisterPageListeners() {
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', handleRegister);
    }
}

function handleRegister(e) {
    e.preventDefault();
    
    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value.trim();
    const confirmPassword = document.getElementById('confirmPassword').value.trim();
    
    // Clear previous errors
    clearFormErrors();
    
    // Validate form
    let isValid = true;
    
    if (!name) {
        showFieldError('nameError', 'Name is required');
        isValid = false;
    }
    
    if (!email) {
        showFieldError('emailError', 'Email is required');
        isValid = false;
    } else if (!isValidEmail(email)) {
        showFieldError('emailError', 'Please enter a valid email address');
        isValid = false;
    }
    
    if (!password) {
        showFieldError('passwordError', 'Password is required');
        isValid = false;
    } else if (password.length < 6) {
        showFieldError('passwordError', 'Password must be at least 6 characters');
        isValid = false;
    }
    
    if (!confirmPassword) {
        showFieldError('confirmPasswordError', 'Please confirm your password');
        isValid = false;
    } else if (password !== confirmPassword) {
        showFieldError('confirmPasswordError', 'Passwords do not match');
        isValid = false;
    }
    
    if (!isValid) return;
    
    // Show loading state
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Creating Account...';
    submitBtn.disabled = true;
    
    // Send registration request to backend
    fetch('auth/register.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            name: name,
            email: email,
            password: password,
            confirmPassword: confirmPassword
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.auto_login && data.user) {
                // User was automatically logged in
                currentUser = data.user;
                isLoggedIn = true;
                localStorage.setItem('currentUser', JSON.stringify(data.user));
                
                // Show success message with loading indicator
                const successDiv = document.getElementById('registerSuccess');
                if (successDiv) {
                    successDiv.classList.add('redirecting');
                }
                showRegisterSuccess('Account created successfully! Redirecting to home page...');
                
                // Redirect to home page after 2 seconds
                setTimeout(() => {
                    window.location.href = 'index.html';
                }, 2000);
            } else {
                // Show success message without redirect (fallback)
                showRegisterSuccess();
            }
            
            // Clear form
            document.getElementById('registerForm').reset();
        } else if (data.errors) {
            // Show field-specific errors
            Object.keys(data.errors).forEach(field => {
                const errorField = field === 'confirmPassword' ? 'confirmPasswordError' : field + 'Error';
                showFieldError(errorField, data.errors[field]);
            });
        } else {
            showRegisterError(data.error || 'Registration failed. Please try again.');
        }
    })
    .catch(error => {
        console.error('Registration error:', error);
        showRegisterError('Registration failed. Please check your connection and try again.');
    })
    .finally(() => {
        // Reset button state
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
}

function showRegisterError(message) {
    const errorDiv = document.getElementById('registerError');
    const errorText = document.getElementById('registerErrorText');
    const successDiv = document.getElementById('registerSuccess');
    
    if (errorDiv && errorText) {
        errorText.textContent = message;
        errorDiv.classList.remove('hidden');
    }
    if (successDiv) {
        successDiv.classList.add('hidden');
    }
}

function showRegisterSuccess(customMessage = null) {
    const successDiv = document.getElementById('registerSuccess');
    const errorDiv = document.getElementById('registerError');
    
    if (successDiv) {
        // Update message if custom message provided
        if (customMessage) {
            const messageElement = successDiv.querySelector('p');
            if (messageElement) {
                messageElement.textContent = customMessage;
            }
        }
        
        successDiv.classList.remove('hidden');
    }
    if (errorDiv) {
        errorDiv.classList.add('hidden');
    }
}

// ADMIN PAGE FUNCTIONALITY
function setupAdminPageListeners() {
    // Sidebar navigation
    const sidebarLinks = document.querySelectorAll('.sidebar-link');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const section = link.getAttribute('data-section');
            showAdminSection(section);
            
            // Update active link
            sidebarLinks.forEach(l => l.classList.remove('active'));
            link.classList.add('active');
        });
    });
    
    // Create post form
    const createPostForm = document.getElementById('createPostForm');
    if (createPostForm) {
        createPostForm.addEventListener('submit', handleCreatePost);
    }
    
    const saveDraftBtn = document.getElementById('saveDraftBtn');
    if (saveDraftBtn) {
        saveDraftBtn.addEventListener('click', () => handleCreatePost(null, true));
    }
    
    // Create user form
    const createUserForm = document.getElementById('createUserForm');
    if (createUserForm) {
        createUserForm.addEventListener('submit', handleCreateUser);
    }
    
    // Modal event listeners
    setupAdminModals();
}

function showAdminSection(sectionId) {
    // Hide all sections
    const sections = document.querySelectorAll('.admin-section');
    sections.forEach(section => section.classList.remove('active'));
    
    // Show selected section
    const targetSection = document.getElementById(sectionId);
    if (targetSection) {
        targetSection.classList.add('active');
    }
}

function loadAdminContent() {
    loadAdminStats();
    loadPostsTable();
    loadUsersTable();
}

function loadAdminStats() {
    // Fetch stats from backend
    fetch('admin/get_stats.php')
    .then(response => response.json())
    .then(data => {
        if (data.success && data.stats) {
            const stats = data.stats;
            
            const totalPostsEl = document.getElementById('totalPosts');
            const publishedPostsEl = document.getElementById('publishedPosts');
            const draftPostsEl = document.getElementById('draftPosts');
            const totalUsersEl = document.getElementById('totalUsers');
            
            if (totalPostsEl) totalPostsEl.textContent = stats.total_posts;
            if (publishedPostsEl) publishedPostsEl.textContent = stats.published_posts;
            if (draftPostsEl) draftPostsEl.textContent = stats.draft_posts;
            if (totalUsersEl) totalUsersEl.textContent = stats.total_users;
        } else {
            console.error('Failed to load admin stats:', data.error);
        }
    })
    .catch(error => {
        console.error('Error loading admin stats:', error);
    });
}

function loadPostsTable() {
    const tableBody = document.getElementById('postsTableBody');
    if (!tableBody) return;
    
    tableBody.innerHTML = blogPosts.map(post => `
        <tr>
            <td>${post.title}</td>
            <td>${post.author}</td>
            <td>${formatDate(post.date)}</td>
            <td>
                <span class="status-badge status-${post.status}">
                    ${post.status.charAt(0).toUpperCase() + post.status.slice(1)}
                </span>
            </td>
            <td>
                <div class="action-buttons">
                    <button class="btn btn-primary btn-small" onclick="editPost(${post.id})">Edit</button>
                    <button class="btn btn-danger btn-small" onclick="deletePost(${post.id})">Delete</button>
                </div>
            </td>
        </tr>
    `).join('');
}

function handleCreatePost(e, isDraft = false) {
    if (e) e.preventDefault();
    
    const title = document.getElementById('postTitle').value.trim();
    const content = document.getElementById('postContent').value.trim();
    
    // Clear previous errors
    clearFormErrors();
    
    // Validate form
    let isValid = true;
    
    if (!title) {
        showFieldError('titleError', 'Title is required');
        isValid = false;
    }
    
    if (!content) {
        showFieldError('contentError', 'Content is required');
        isValid = false;
    }
    
    if (!isValid) return;
    
    // Create new post
    const newPost = {
        id: blogPosts.length + 1,
        title: title,
        content: content,
        author: currentUser.name,
        date: new Date().toISOString().split('T')[0],
        status: isDraft ? 'draft' : 'published'
    };
    
    blogPosts.push(newPost);
    
    // Show success message
    showCreatePostSuccess();
    
    // Clear form
    document.getElementById('createPostForm').reset();
    
    // Reload admin content
    loadAdminStats();
    loadPostsTable();
}

function showCreatePostSuccess() {
    const successDiv = document.getElementById('createPostSuccess');
    if (successDiv) {
        successDiv.classList.remove('hidden');
        setTimeout(() => {
            successDiv.classList.add('hidden');
        }, 3000);
    }
}

function setupAdminModals() {
    // Edit post modal
    const editModal = document.getElementById('editPostModal');
    const closeEditModal = document.getElementById('closeEditModal');
    const cancelEdit = document.getElementById('cancelEdit');
    const editForm = document.getElementById('editPostForm');
    
    if (closeEditModal) {
        closeEditModal.addEventListener('click', () => {
            editModal.classList.add('hidden');
        });
    }
    
    if (cancelEdit) {
        cancelEdit.addEventListener('click', () => {
            editModal.classList.add('hidden');
        });
    }
    
    if (editForm) {
        editForm.addEventListener('submit', handleEditPost);
    }
    
    // Delete confirmation modal
    const deleteModal = document.getElementById('deleteModal');
    const confirmDelete = document.getElementById('confirmDelete');
    const cancelDelete = document.getElementById('cancelDelete');
    
    if (cancelDelete) {
        cancelDelete.addEventListener('click', () => {
            deleteModal.classList.add('hidden');
        });
    }
    
    if (confirmDelete) {
        confirmDelete.addEventListener('click', handleDeletePost);
    }
    
    // Edit user modal
    const editUserModal = document.getElementById('editUserModal');
    const closeEditUserModal = document.getElementById('closeEditUserModal');
    const cancelEditUser = document.getElementById('cancelEditUser');
    const editUserForm = document.getElementById('editUserForm');
    
    if (closeEditUserModal) {
        closeEditUserModal.addEventListener('click', () => {
            editUserModal.classList.add('hidden');
        });
    }
    
    if (cancelEditUser) {
        cancelEditUser.addEventListener('click', () => {
            editUserModal.classList.add('hidden');
        });
    }
    
    if (editUserForm) {
        editUserForm.addEventListener('submit', handleEditUser);
    }
    
    // Delete user confirmation modal
    const deleteUserModal = document.getElementById('deleteUserModal');
    const confirmDeleteUser = document.getElementById('confirmDeleteUser');
    const cancelDeleteUser = document.getElementById('cancelDeleteUser');
    
    if (cancelDeleteUser) {
        cancelDeleteUser.addEventListener('click', () => {
            deleteUserModal.classList.add('hidden');
        });
    }
    
    if (confirmDeleteUser) {
        confirmDeleteUser.addEventListener('click', handleDeleteUser);
    }
    
    // Close modals when clicking outside
    if (editModal) {
        editModal.addEventListener('click', (e) => {
            if (e.target === editModal) {
                editModal.classList.add('hidden');
            }
        });
    }
    
    if (deleteModal) {
        deleteModal.addEventListener('click', (e) => {
            if (e.target === deleteModal) {
                deleteModal.classList.add('hidden');
            }
        });
    }
    
    if (editUserModal) {
        editUserModal.addEventListener('click', (e) => {
            if (e.target === editUserModal) {
                editUserModal.classList.add('hidden');
            }
        });
    }
    
    if (deleteUserModal) {
        deleteUserModal.addEventListener('click', (e) => {
            if (e.target === deleteUserModal) {
                deleteUserModal.classList.add('hidden');
            }
        });
    }
}

function editPost(postId) {
    const post = blogPosts.find(p => p.id === postId);
    if (!post) return;
    
    currentEditingPost = postId;
    
    // Populate edit form
    document.getElementById('editPostTitle').value = post.title;
    document.getElementById('editPostContent').value = post.content;
    
    // Show modal
    document.getElementById('editPostModal').classList.remove('hidden');
}

function handleEditPost(e) {
    e.preventDefault();
    
    const title = document.getElementById('editPostTitle').value.trim();
    const content = document.getElementById('editPostContent').value.trim();
    
    if (!title || !content) {
        alert('Please fill in all fields');
        return;
    }
    
    // Update post
    const postIndex = blogPosts.findIndex(p => p.id === currentEditingPost);
    if (postIndex !== -1) {
        blogPosts[postIndex].title = title;
        blogPosts[postIndex].content = content;
    }
    
    // Hide modal
    document.getElementById('editPostModal').classList.add('hidden');
    
    // Reload table
    loadPostsTable();
    
    // Show success message
    alert('Post updated successfully!');
}

function deletePost(postId) {
    currentEditingPost = postId;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function handleDeletePost() {
    const postIndex = blogPosts.findIndex(p => p.id === currentEditingPost);
    if (postIndex !== -1) {
        blogPosts.splice(postIndex, 1);
    }
    
    // Hide modal
    document.getElementById('deleteModal').classList.add('hidden');
    
    // Reload admin content
    loadAdminStats();
    loadPostsTable();
    
    // Show success message
    alert('Post deleted successfully!');
}

// USER MANAGEMENT FUNCTIONS
function loadUsersTable() {
    const tableBody = document.getElementById('usersTableBody');
    if (!tableBody) return;
    
    // Show loading state
    tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem;">Loading users...</td></tr>';
    
    // Fetch users from backend
    fetch('admin/get_users.php')
    .then(response => response.json())
    .then(data => {
        if (data.success && data.users) {
            tableBody.innerHTML = data.users.map(user => `
                <tr>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td>
                        <span class="status-badge status-${user.role}">
                            ${user.role.charAt(0).toUpperCase() + user.role.slice(1)}
                        </span>
                    </td>
                    <td>
                        <span class="status-badge status-${user.status || 'active'}">
                            ${(user.status || 'active').charAt(0).toUpperCase() + (user.status || 'active').slice(1)}
                        </span>
                    </td>
                    <td>${user.date_joined || 'Recently'}</td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-primary btn-small" onclick="editUser(${user.id})">Edit</button>
                            ${user.id !== currentUser.id ? `<button class="btn btn-danger btn-small" onclick="deleteUser(${user.id})">Delete</button>` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');
        } else {
            tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem;">Failed to load users</td></tr>';
        }
    })
    .catch(error => {
        console.error('Error loading users:', error);
        tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 2rem;">Error loading users</td></tr>';
    });
}

function handleCreateUser(e) {
    e.preventDefault();
    
    const name = document.getElementById('userName').value.trim();
    const email = document.getElementById('userEmail').value.trim();
    const password = document.getElementById('userPassword').value.trim();
    const role = document.getElementById('userRole').value;
    const status = document.getElementById('userStatus').value;
    
    // Clear previous errors
    clearFormErrors();
    
    // Validate form
    let isValid = true;
    
    if (!name) {
        showFieldError('nameError', 'Name is required');
        isValid = false;
    }
    
    if (!email) {
        showFieldError('emailError', 'Email is required');
        isValid = false;
    } else if (!isValidEmail(email)) {
        showFieldError('emailError', 'Please enter a valid email address');
        isValid = false;
    }
    
    if (!password) {
        showFieldError('passwordError', 'Password is required');
        isValid = false;
    } else if (password.length < 6) {
        showFieldError('passwordError', 'Password must be at least 6 characters');
        isValid = false;
    }
    
    if (!isValid) return;
    
    // Show loading state
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Creating User...';
    submitBtn.disabled = true;
    
    // Send create user request to backend
    fetch('admin/create_user.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            name: name,
            email: email,
            password: password,
            role: role,
            status: status
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showCreateUserSuccess();
            
            // Clear form
            document.getElementById('createUserForm').reset();
            
            // Reload users table
            loadUsersTable();
            loadAdminStats();
        } else if (data.errors) {
            // Show field-specific errors
            Object.keys(data.errors).forEach(field => {
                showFieldError(field + 'Error', data.errors[field]);
            });
        } else {
            alert(data.error || 'Failed to create user');
        }
    })
    .catch(error => {
        console.error('Create user error:', error);
        alert('Failed to create user. Please try again.');
    })
    .finally(() => {
        // Reset button state
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
}

function showCreateUserSuccess() {
    const successDiv = document.getElementById('createUserSuccess');
    if (successDiv) {
        successDiv.classList.remove('hidden');
        setTimeout(() => {
            successDiv.classList.add('hidden');
        }, 3000);
    }
}

function editUser(userId) {
    // Fetch user data from backend
    fetch(`admin/get_user.php?id=${userId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success && data.user) {
            const user = data.user;
            currentEditingUser = userId;
            
            // Populate edit form
            document.getElementById('editUserName').value = user.name;
            document.getElementById('editUserEmail').value = user.email;
            document.getElementById('editUserRole').value = user.role;
            document.getElementById('editUserStatus').value = user.status || 'active';
            
            // Show modal
            document.getElementById('editUserModal').classList.remove('hidden');
        } else {
            alert('Failed to load user data');
        }
    })
    .catch(error => {
        console.error('Error loading user:', error);
        alert('Failed to load user data');
    });
}

function handleEditUser(e) {
    e.preventDefault();
    
    const name = document.getElementById('editUserName').value.trim();
    const email = document.getElementById('editUserEmail').value.trim();
    const role = document.getElementById('editUserRole').value;
    const status = document.getElementById('editUserStatus').value;
    
    if (!name || !email) {
        alert('Please fill in all required fields');
        return;
    }
    
    // Show loading state
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.textContent = 'Updating...';
    submitBtn.disabled = true;
    
    // Send update request to backend
    fetch('admin/edit_user.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            id: currentEditingUser,
            name: name,
            email: email,
            role: role,
            status: status
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Hide modal
            document.getElementById('editUserModal').classList.add('hidden');
            
            // Reload table
            loadUsersTable();
            
            // Update current user if editing self
            if (currentEditingUser === currentUser.id) {
                currentUser.name = name;
                currentUser.email = email;
                currentUser.role = role;
                localStorage.setItem('currentUser', JSON.stringify(currentUser));
            }
            
            // Show success message
            alert('User updated successfully!');
        } else if (data.errors) {
            // Show first error
            const firstError = Object.values(data.errors)[0];
            alert(firstError);
        } else {
            alert(data.error || 'Failed to update user');
        }
    })
    .catch(error => {
        console.error('Edit user error:', error);
        alert('Failed to update user. Please try again.');
    })
    .finally(() => {
        // Reset button state
        submitBtn.textContent = originalText;
        submitBtn.disabled = false;
    });
}

function deleteUser(userId) {
    if (userId === currentUser.id) {
        alert('You cannot delete your own account');
        return;
    }
    
    currentEditingUser = userId;
    document.getElementById('deleteUserModal').classList.remove('hidden');
}

function handleDeleteUser() {
    // Show loading state
    const confirmBtn = document.getElementById('confirmDeleteUser');
    const originalText = confirmBtn.textContent;
    confirmBtn.textContent = 'Deleting...';
    confirmBtn.disabled = true;
    
    // Send delete request to backend
    fetch('admin/delete_user.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            id: currentEditingUser
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Hide modal
            document.getElementById('deleteUserModal').classList.add('hidden');
            
            // Reload admin content
            loadAdminStats();
            loadUsersTable();
            
            // Show success message
            alert('User deleted successfully!');
        } else {
            alert(data.error || 'Failed to delete user');
        }
    })
    .catch(error => {
        console.error('Delete user error:', error);
        alert('Failed to delete user. Please try again.');
    })
    .finally(() => {
        // Reset button state
        confirmBtn.textContent = originalText;
        confirmBtn.disabled = false;
    });
}

// UTILITY FUNCTIONS
function logout() {
    currentUser = null;
    isLoggedIn = false;
    localStorage.removeItem('currentUser');
    window.location.href = 'index.html';
}

function clearFormErrors() {
    const errorElements = document.querySelectorAll('.error-text');
    errorElements.forEach(el => el.textContent = '');
    
    const errorMessages = document.querySelectorAll('.error-message');
    errorMessages.forEach(el => el.classList.add('hidden'));
}

function showFieldError(fieldId, message) {
    const errorElement = document.getElementById(fieldId);
    if (errorElement) {
        errorElement.textContent = message;
    }
}

function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

function truncateText(text, maxLength) {
    if (text.length <= maxLength) return text;
    return text.substr(0, maxLength) + '...';
}

// Global functions for onclick handlers
window.showPostDetails = showPostDetails;
window.editPost = editPost;
window.deletePost = deletePost;
window.editUser = editUser;
window.deleteUser = deleteUser;