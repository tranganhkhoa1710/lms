const API = {
    // ============================================
    // 1. GET REQUEST
    // ============================================
    async get(endpoint, params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const url = `${CONFIG.API_BASE_URL}${endpoint}${queryString ? '?' + queryString : ''}`;
        
        try {
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN,
                    'Accept': 'application/json'
                }
            });
            
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return { success: false, message: 'Lỗi kết nối!' };
        }
    },
    
    // ============================================
    // 2. POST REQUEST
    // ============================================
    async post(endpoint, data) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}${endpoint}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                },
                body: JSON.stringify(data)
            });
            
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return { success: false, message: 'Lỗi kết nối!' };
        }
    },
    
    // ============================================
    // 3. PUT REQUEST
    // ============================================
    async put(endpoint, data) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}${endpoint}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                },
                body: JSON.stringify(data)
            });
            
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return { success: false, message: 'Lỗi kết nối!' };
        }
    },
    
    // ============================================
    // 4. DELETE REQUEST
    // ============================================
    async delete(endpoint) {
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}${endpoint}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': CONFIG.CSRF_TOKEN
                }
            });
            
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return { success: false, message: 'Lỗi kết nối!' };
        }
    },
    
    // ============================================
    // 5. UPLOAD FILE
    // ============================================
    async uploadFile(endpoint, file) {
        const formData = new FormData();
        formData.append('file', file);
        formData.append('csrf_token', CONFIG.CSRF_TOKEN);
        
        try {
            const response = await fetch(`${CONFIG.API_BASE_URL}${endpoint}`, {
                method: 'POST',
                body: formData
            });
            
            return await response.json();
        } catch (error) {
            console.error('API Error:', error);
            return { success: false, message: 'Lỗi upload!' };
        }
    },
    
    // ============================================
    // 6. STUDENT API
    // ============================================
    students: {
        getAll: (params) => API.get('get_student.php', params),
        getById: (id) => API.get(`get_student.php?id=${id}`),
        create: (data) => API.post('add_student.php', data),
        update: (id, data) => API.put(`edit_student.php?id=${id}`, data),
        delete: (id) => API.delete(`delete_student.php?id=${id}`),
        enroll: (data) => API.post('enroll_student.php', data)
    },
    
    // ============================================
    // 7. COURSE API
    // ============================================
    courses: {
        getAll: (params) => API.get('get_course.php', params),
        getById: (id) => API.get(`get_course.php?id=${id}`),
        create: (data) => API.post('add_course.php', data),
        update: (id, data) => API.put(`edit_course.php?id=${id}`, data),
        delete: (id) => API.delete(`delete_course.php?id=${id}`),
        search: (keyword) => API.get('search_course.php', { keyword })
    },
    
    // ============================================
    // 8. INSTRUCTOR API
    // ============================================
    instructors: {
        getAll: (params) => API.get('get_instructor.php', params),
        getById: (id) => API.get(`get_instructor.php?id=${id}`),
        create: (data) => API.post('add_instructor.php', data),
        update: (id, data) => API.put(`edit_instructor.php?id=${id}`, data),
        delete: (id) => API.delete(`delete_instructor.php?id=${id}`)
    },
    
        // ============================================
        // 9. CLASS API
        // ============================================
        classes: {
            getAll: (params) => API.get('get_class.php', params),
            getById: (id) => API.get(`get_class.php?id=${id}`),
            create: (data) => API.post('add_class.php', data),
            update: (id, data) => API.put(`edit_class.php?id=${id}`, data),
            delete: (id) => API.delete(`delete_class.php?id=${id}`)
        }
    };