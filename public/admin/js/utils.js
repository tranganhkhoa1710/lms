const Utils = {
    // ============================================
    // 1. FORMAT NGÀY THÁNG
    // ============================================
    formatDate(date, format = 'dd/mm/yyyy') {
        if (!date) return '';
        
        const d = new Date(date);
        const day = String(d.getDate()).padStart(2, '0');
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const year = d.getFullYear();
        
        switch (format) {
            case 'dd/mm/yyyy':
                return `${day}/${month}/${year}`;
            case 'yyyy-mm-dd':
                return `${year}-${month}-${day}`;
            case 'full':
                return `${day}/${month}/${year} ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
            default:
                return `${day}/${month}/${year}`;
        }
    },

    // ============================================
    // 2. FORMAT TIỀN TỆ
    // ============================================
    formatCurrency(amount, currency = 'VND') {
        if (!amount) return '0 ₫';
        
        return new Intl.NumberFormat('vi-VN', {
            style: 'currency',
            currency: currency
        }).format(amount);
    },

    // ============================================
    // 3. FORMAT SỐ
    // ============================================
    formatNumber(number, decimals = 0) {
        if (number === null || number === undefined) return '0';
        return new Intl.NumberFormat('vi-VN').format(Number(number).toFixed(decimals));
    },

    // ============================================
    // 4. TẠO SLUG
    // ============================================
    createSlug(string) {
        if (!string) return '';
        
        string = string.toLowerCase().trim();
        string = string.replace(/à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ/g, 'a');
        string = string.replace(/è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ/g, 'e');
        string = string.replace(/ì|í|ị|ỉ|ĩ/g, 'i');
        string = string.replace(/ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ/g, 'o');
        string = string.replace(/ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ/g, 'u');
        string = string.replace(/ỳ|ý|ỵ|ỷ|ỹ/g, 'y');
        string = string.replace(/đ/g, 'd');
        string = string.replace(/[^a-z0-9-]/g, '-');
        string = string.replace(/-+/g, '-');
        string = string.replace(/^-+|-+$/g, '');
        
        return string;
    },

    // ============================================
    // 5. TRUNCATE TEXT
    // ============================================
    truncateText(text, maxLength = 100) {
        if (!text) return '';
        if (text.length <= maxLength) return text;
        return text.substring(0, maxLength) + '...';
    },

    // ============================================
    // 6. DEBOUNCE
    // ============================================
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    // ============================================
    // 7. THROTTLE
    // ============================================
    throttle(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },

    // ============================================
    // 8. VALIDATE EMAIL
    // ============================================
    isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    },

    // ============================================
    // 9. VALIDATE PHONE
    // ============================================
    isValidPhone(phone) {
        const phoneRegex = /^(0|\+84)[0-9]{9}$/;
        return phoneRegex.test(phone);
    },

    // ============================================
    // 10. VALIDATE PASSWORD
    // ============================================
    validatePassword(password) {
        const errors = [];
        
        if (password.length < 8) {
            errors.push('Mật khẩu phải có ít nhất 8 ký tự');
        }
        if (!/[a-z]/.test(password)) {
            errors.push('Mật khẩu phải có ít nhất 1 chữ thường');
        }
        if (!/[A-Z]/.test(password)) {
            errors.push('Mật khẩu phải có ít nhất 1 chữ hoa');
        }
        if (!/[0-9]/.test(password)) {
            errors.push('Mật khẩu phải có ít nhất 1 số');
        }
        if (!/[^a-zA-Z0-9]/.test(password)) {
            errors.push('Mật khẩu phải có ít nhất 1 ký tự đặc biệt');
        }
        
        return {
            isValid: errors.length === 0,
            errors: errors
        };
    },

    // ============================================
    // 11. VALIDATE URL
    // ============================================
    isValidURL(url) {
        const urlRegex = /^(https?:\/\/)?([\da-z\.-]+)\.([a-z\.]{2,6})([\/\w \.-]*)*\/?$/;
        return urlRegex.test(url);
    },

    // ============================================
    // 12. VALIDATE FILE
    // ============================================
    validateFile(file, maxSize = 5 * 1024 * 1024, allowedTypes = []) {
        const errors = [];
        
        if (file.size > maxSize) {
            errors.push(`File quá lớn! Tối đa ${this.formatFileSize(maxSize)}`);
        }
        
        if (allowedTypes.length > 0 && !allowedTypes.includes(file.type)) {
            errors.push('Loại file không hợp lệ!');
        }
        
        return {
            isValid: errors.length === 0,
            errors: errors
        };
    },

    // ============================================
    // 13. FORMAT FILE SIZE
    // ============================================
    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },

    // ============================================
    // 14. GENERATE RANDOM STRING
    // ============================================
    generateRandomString(length = 10) {
        const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        let result = '';
        for (let i = 0; i < length; i++) {
            result += characters.charAt(Math.floor(Math.random() * characters.length));
        }
        return result;
    },

    // ============================================
    // 15. GENERATE UUID
    // ============================================
    generateUUID() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
            const r = Math.random() * 16 | 0;
            const v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    },

    // ============================================
    // 16. DEEP CLONE
    // ============================================
    deepClone(obj) {
        return JSON.parse(JSON.stringify(obj));
    },

    // ============================================
    // 17. MERGE OBJECTS
    // ============================================
    mergeObjects(...objects) {
        return Object.assign({}, ...objects);
    },

    // ============================================
    // 18. GET QUERY PARAM
    // ============================================
    getQueryParam(param) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(param);
    },

    // ============================================
    // 19. SET QUERY PARAM
    // ============================================
    setQueryParam(param, value) {
        const url = new URL(window.location);
        url.searchParams.set(param, value);
        window.history.pushState({}, '', url);
    },

    // ============================================
    // 20. REMOVE QUERY PARAM
    // ============================================
    removeQueryParam(param) {
        const url = new URL(window.location);
        url.searchParams.delete(param);
        window.history.pushState({}, '', url);
    },

    // ============================================
    // 21. COPY TO CLIPBOARD
    // ============================================
    async copyToClipboard(text) {
        try {
            await navigator.clipboard.writeText(text);
            showNotification('Đã sao chép vào clipboard!', 'success');
            return true;
        } catch (error) {
            showNotification('Không thể sao chép!', 'error');
            return false;
        }
    },

    // ============================================
    // 22. DOWNLOAD FILE
    // ============================================
    downloadFile(url, filename) {
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    },

    // ============================================
    // 23. OPEN MODAL
    // ============================================
    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    },

    // ============================================
    // 24. CLOSE MODAL
    // ============================================
    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    },

    // ============================================
    // 25. TOGGLE MODAL
    // ============================================
    toggleModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.toggle('active');
            document.body.style.overflow = modal.classList.contains('active') ? 'hidden' : '';
        }
    },

    // ============================================
    // 26. SHOW TOAST
    // ============================================
    showToast(message, type = 'success', duration = 3000) {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.innerHTML = `
            <span>${message}</span>
            <button class="close-toast">&times;</button>
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, duration);
        
        toast.querySelector('.close-toast').addEventListener('click', () => {
            toast.remove();
        });
    },

    // ============================================
    // 27. SHOW CONFIRM
    // ============================================
    async showConfirm(message) {
        return new Promise((resolve) => {
            const confirmBox = document.createElement('div');
            confirmBox.className = 'confirm-box';
            confirmBox.innerHTML = `
                <div class="confirm-content">
                    <p>${message}</p>
                    <div class="confirm-buttons">
                        <button class="btn btn-primary" id="confirm-yes">Đồng ý</button>
                        <button class="btn btn-secondary" id="confirm-no">Hủy</button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(confirmBox);
            
            document.getElementById('confirm-yes').addEventListener('click', () => {
                confirmBox.remove();
                resolve(true);
            });
            
            document.getElementById('confirm-no').addEventListener('click', () => {
                confirmBox.remove();
                resolve(false);
            });
            
            confirmBox.addEventListener('click', (e) => {
                if (e.target === confirmBox) {
                    confirmBox.remove();
                    resolve(false);
                }
            });
        });
    },

    // ============================================
    // 28. SHOW ALERT
    // ============================================
    showAlert(message) {
        return new Promise((resolve) => {
            const alertBox = document.createElement('div');
            alertBox.className = 'alert-box';
            alertBox.innerHTML = `
                <div class="alert-content">
                    <p>${message}</p>
                    <button class="btn btn-primary" id="alert-ok">OK</button>
                </div>
            `;
            
            document.body.appendChild(alertBox);
            
            document.getElementById('alert-ok').addEventListener('click', () => {
                alertBox.remove();
                resolve();
            });
        });
    },

    // ============================================
    // 29. SHOW LOADING
    // ============================================
    showLoading(element) {
        element.innerHTML = '<div class="spinner"></div>';
    },

    // ============================================
    // 30. HIDE LOADING
    // ============================================
    hideLoading(element) {
        element.innerHTML = '';
    },

    // ============================================
    // 31. SHOW SPINNER
    // ============================================
    showSpinner() {
        const spinner = document.createElement('div');
        spinner.className = 'loading-overlay';
        spinner.innerHTML = '<div class="spinner"></div>';
        document.body.appendChild(spinner);
        return spinner;
    },

    // ============================================
    // 32. HIDE SPINNER
    // ============================================
    hideSpinner(spinner) {
        if (spinner && spinner.parentNode) {
            spinner.remove();
        }
    },

    // ============================================
    // 33. SORT ARRAY
    // ============================================
    sortArray(array, key, direction = 'asc') {
        return array.sort((a, b) => {
            const valueA = a[key];
            const valueB = b[key];
            
            if (direction === 'asc') {
                return valueA > valueB ? 1 : -1;
            } else {
                return valueA < valueB ? 1 : -1;
            }
        });
    },

    // ============================================
    // 34. FILTER ARRAY
    // ============================================
    filterArray(array, condition) {
        return array.filter(condition);
    },

    // ============================================
    // 35. MAP ARRAY
    // ============================================
    mapArray(array, mapper) {
        return array.map(mapper);
    },

    // ============================================
    // 36. REDUCE ARRAY
    // ============================================
    reduceArray(array, reducer, initialValue) {
        return array.reduce(reducer, initialValue);
    },

    // ============================================
    // 37. FIND IN ARRAY
    // ============================================
    findInArray(array, condition) {
        return array.find(condition);
    },

    // ============================================
    // 38. FIND INDEX IN ARRAY
    // ============================================
    findIndexInArray(array, condition) {
        return array.findIndex(condition);
    },

    // ============================================
    // 39. CHECK IF IN ARRAY
    // ============================================
    isInArray(array, value) {
        return array.includes(value);
    },

    // ============================================
    // 40. UNIQUE ARRAY
    // ============================================
    uniqueArray(array) {
        return [...new Set(array)];
    },

    // ============================================
    // 41. CHUNK ARRAY
    // ============================================
    chunkArray(array, size) {
        const chunks = [];
        for (let i = 0; i < array.length; i += size) {
            chunks.push(array.slice(i, i + size));
        }
        return chunks;
    },

    // ============================================
    // 42. FLATTEN ARRAY
    // ============================================
    flattenArray(array) {
        return array.flat();
    },

    // ============================================
    // 43. GROUP BY
    // ============================================
    groupBy(array, key) {
        return array.reduce((result, item) => {
            const group = item[key];
            if (!result[group]) {
                result[group] = [];
            }
            result[group].push(item);
            return result;
        }, {});
    },

    // ============================================
    // 44. SUM ARRAY
    // ============================================
    sumArray(array, key) {
        return array.reduce((sum, item) => sum + (item[key] || 0), 0);
    },

        // ============================================
        // 45. AVG ARRAY
        // ============================================
        avgArray(array, key) {
            return this.sumArray(array, key) / array.length;
        }
    };