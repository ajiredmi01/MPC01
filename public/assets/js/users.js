// public/assets/js/users.js



// Ambil roles user yang login dari HTML dataset (sudah ada di <html data-...>)
const currentUserRoles = parseInt(document.documentElement.dataset.currentUserRoles || 0);

// Definisikan bitmask role (sama seperti sebelumnya)
const ROLE_DETAIL_USER = 32;
const ROLE_EDIT_USER   = 64;
const ROLE_HAPUS_USER  = 512;

$(document).ready(function () {
	const API_URL = document.documentElement.dataset.apiUrl;
	const API_TOKEN = document.documentElement.dataset.apiToken;

	if (!API_URL || !API_TOKEN) {
		console.error('API_URL atau API_TOKEN tidak ada!');
		return;
	}

	let currentPage = 1;
	const limit = 10;
	let totalItems = 0;
	let searchQuery = '';

	// Configure jQuery AJAX to send credentials (cookies) with same-site requests
	$.ajaxSetup({
		xhrFields: {
			withCredentials: true
		}
	});

	function loadUsers(page = 1, search = '') {
		const offset = (page - 1) * limit;
		const url = `${API_URL}users.php?token=${API_TOKEN}&action=getAll&limit=${limit}&offset=${offset}&search=${encodeURIComponent(search)}`;

		console.log('AJAX URL:', url); // HARUS MUNCUL

		$.ajax({
			url: url,
			method: 'GET',
			dataType: 'json',
			xhrFields: {
				withCredentials: true
			},
			success: function (response) {
				const $userList = $('#userList').empty();
				const $resultCount = $('#resultCount').text('');

				if (response.error) {
					$userList.append(`<li class="list-group-item text-danger">Gagal: ${response.message || response.error}</li>`);
					return;
				}

				if (!response.data || response.data.length === 0) {
					$userList.append('<li class="list-group-item text-muted">Tidak ada data</li>');
					updatePagination(page, 0, limit);
					return;
				}

				totalItems = response.total;

				$.each(response.data, function (i, user) {
					// HITUNG roleText DULU
					let roleText = 'Tidak ada izin';

					if (user.roles > 0) {
						const roleNames = [];

						const ROLE_BACA_ARTIKEL     = 1;
						const ROLE_EDIT_ARTIKEL     = 2;
						const ROLE_PUBLISH_ARTIKEL  = 4;
						const ROLE_TAMBAH_ARTIKEL   = 8;
						const ROLE_HAPUS_ARTIKEL    = 16;
						const ROLE_DETAIL_USER      = 32;
						const ROLE_EDIT_USER        = 64;
						const ROLE_AKTIFKAN_USER    = 128;
						const ROLE_TAMBAH_USER      = 256;
						const ROLE_HAPUS_USER       = 512;
						const ROLE_ATUR_ROLE        = 1024;
						const ROLE_SEMUA            = 2047;

						if (user.roles & ROLE_BACA_ARTIKEL)     roleNames.push('Baca Artikel');
						if (user.roles & ROLE_EDIT_ARTIKEL)     roleNames.push('Edit Artikel');
						if (user.roles & ROLE_PUBLISH_ARTIKEL)  roleNames.push('Publish Artikel');
						if (user.roles & ROLE_TAMBAH_ARTIKEL)   roleNames.push('Tambah Artikel');
						if (user.roles & ROLE_HAPUS_ARTIKEL)    roleNames.push('Hapus Artikel');
						if (user.roles & ROLE_DETAIL_USER)      roleNames.push('Detail User');
						if (user.roles & ROLE_EDIT_USER)        roleNames.push('Edit User');
						if (user.roles & ROLE_AKTIFKAN_USER)    roleNames.push('Aktifkan User');
						if (user.roles & ROLE_TAMBAH_USER)      roleNames.push('Tambah User');
						if (user.roles & ROLE_HAPUS_USER)       roleNames.push('Hapus User');
						if (user.roles & ROLE_ATUR_ROLE)        roleNames.push('Mengatur Role');

						if (user.roles === ROLE_SEMUA) {
							roleText = 'Semua Role';
						} else {
							roleText = roleNames.length > 0 ? roleNames.join(', ') : 'Tidak ada izin';
						}
					}

					// BARU APPEND SETELAH roleText SIAP
					$userList.append(`
						<li class="list-group-item d-flex justify-content-between align-items-center">
							<div>
								<strong>${user.name}</strong> (${user.email || '-'})<br>
								<small class="text-muted">Roles: ${roleText}</small>
							</div>
							<div>
							    ${((currentUserRoles & ROLE_DETAIL_USER) === ROLE_DETAIL_USER) 
							        ? `<button class="btn btn-info btn-sm me-1 detail-btn" data-id="${user.id}">Detail</button>` 
							        : ''}
							    ${((currentUserRoles & ROLE_EDIT_USER) === ROLE_EDIT_USER) 
							        ? `<button class="btn btn-warning btn-sm me-1 edit-btn" data-id="${user.id}">Edit</button>` 
							        : ''}
							    ${((currentUserRoles & ROLE_HAPUS_USER) === ROLE_HAPUS_USER) 
							        ? `<button class="btn btn-danger btn-sm delete-btn" data-id="${user.id}">Hapus</button>` 
							        : ''}
							</div>
						</li>
					`);
				});

				$resultCount.text(`Menampilkan ${response.data.length} dari ${totalItems} hasil`);
				updatePagination(page, totalItems, limit);
			},
			error: function (xhr, status, err) {
				$('#userList').html(`<li class="list-group-item text-danger">Error: ${err}</li>`);
			}
		});
	}

	function updatePagination(current, total, limit) {
		const totalPages = Math.ceil(total / limit);
		const $pagination = $('#pagination').empty();

		if (totalPages <= 1) return;

		const add = (text, page, disabled = false, active = false) => {
			$pagination.append(`
				<li class="page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}">
					<a class="page-link" href="#" data-page="${page}">${text}</a>
				</li>`);
		};

		add('First', 1, current === 1);
		add('Prev', current - 1, current === 1);

		for (let i = Math.max(1, current - 2); i <= Math.min(totalPages, current + 2); i++) {
			add(i, i, false, i === current);
		}

		add('Next', current + 1, current === totalPages);
		add('Last', totalPages, current === totalPages);
	}

	// === EVENT LISTENER (PAKAI jQuery) ===
	$(document).on('click', '#refresh', function () {
		currentPage = 1;
		searchQuery = '';
		$('#searchInput').val('');
		loadUsers(1);
	});

	$(document).on('click', '#pagination .page-link', function (e) {
		e.preventDefault();
		const page = parseInt($(this).data('page'));
		if (page && page !== currentPage) {
			currentPage = page;
			loadUsers(page, searchQuery);
		}
	});

	let searchTimeout;
	$(document).on('input', '#searchInput', function () {
		clearTimeout(searchTimeout);
		searchQuery = this.value.trim();
		currentPage = 1;

		searchTimeout = setTimeout(() => {
			loadUsers(1, searchQuery);
		}, 300); // Tun CVD 300ms
	});

	$(document).on('click', '.detail-btn', function () {
		const id = $(this).data('id');
		const API_URL_ARTICLES = document.documentElement.dataset.apiarticlesUrl;

		$.ajax({
			url: `${API_URL}users.php?token=${API_TOKEN}&action=detail&id=${id}`,
			method: 'GET',
			dataType: 'json',
			xhrFields: { withCredentials: true },
			success: function (data) {
				if (data.error) return showToast(data.error, 'danger');

			$('#detailId').text(data.id);
			$('#detailName').text(data.name);
			$('#detailDescription').text(data.description || '-');
			$('#detailEmail').text(data.email);
			$('#detailDateAdd').text(data.date_add);
			$('#detailDateUpdate').text(data.date_update);

			// === LOAD ARTIKEL MILIK USER ===
			const $list = $('#userArticlesList').empty();
			$.ajax({
				url: `${API_URL}users.php?token=${API_TOKEN}&action=getArticlesByUser&iduser=${id}`,
				method: 'GET',
				dataType: 'json',
				xhrFields: { withCredentials: true },
				success: res => {
					if (res.error) {
						$list.append('<li class="list-group-item text-danger">Gagal load artikel</li>');
						return;
					}
					if (!res.data || res.data.length === 0) {
						$list.append('<li class="list-group-item text-muted">Tidak ada artikel</li>');
						return;
					}
					res.data.forEach(art => {
						$list.append(`
							<li class="list-group-item d-flex justify-content-between align-items-center">
								${art.title}
								<button class="btn btn-danger btn-sm remove-article-btn" 
										data-iduser="${id}" data-idarticle="${art.id}">
									Hapus
								</button>
							</li>`);
					});
				},
				error: () => $list.append('<li class="list-group-item text-danger">Error loading articles</li>')
			});

			$('#detailModal').modal('show');
			},
			error: () => showToast('Gagal memuat detail')
		});
	});

	// === HAPUS KEPEMILIKAN ARTIKEL ===
	$(document).on('click', '.remove-article-btn', function () {
		const iduser = $(this).data('iduser');
		const idarticle = $(this).data('idarticle');
		const API_URL_ARTICLES = document.documentElement.dataset.apiarticlesUrl;

		if (!confirm('Hapus artikel ini dari user?')) return;

		$.ajax({
			url: `${API_URL_ARTICLES}articles.php?token=${API_TOKEN}&action=removeOwner`,
			method: 'POST',
			data: {
				iduser: iduser,
				idarticle: idarticle
			},
			dataType: 'json',
			xhrFields: { withCredentials: true },
			success: res => {
				if (res.success) {
					showToast('Artikel dihapus dari user!', 'info');
					$(this).closest('li').remove();
				} else {
					showToast('Gagal: ' + (res.error || 'Unknown'), 'danger');
				}
			},
			error: () => showToast('Gagal hapus')
		});
	});

	$(document).on('click', '#addUserBtn', function () {
	  $('#createForm')[0].reset();
	  $('#createModal').modal('show');
	});

	$('#createForm').on('submit', function (e) {
	  e.preventDefault();
	  const formData = $(this).serialize();

	  $.ajax({
	    url: `${API_URL}users.php?token=${API_TOKEN}&action=create`,
	    method: 'POST',
	    data: formData,
	    dataType: 'json',
	    xhrFields: { withCredentials: true },
	    success: function (res) {
	      if (res.error) {
	        showToast('Error: ' + res.error, 'danger');
	        return;
	      }
	      showToast('User berhasil ditambahkan!', 'success');
	      $('#createModal').modal('hide');
	      loadUsers(1); // refresh dari halaman 1
	    },
	    error: function (xhr) {
	      showToast('Gagal tambah user: ' + xhr.status, 'danger');
	    }
	  });
	});

	$(document).on('click', '.edit-btn', function () {
		const id = $(this).data('id');
		$.ajax({
			url: `${API_URL}users.php?token=${API_TOKEN}&action=detail&id=${id}`,
			method: 'GET',
			dataType: 'json',
			xhrFields: { withCredentials: true },
			success: function (data) {
				if (data.error) return showToast(data.error, 'danger');
				$('#editId').val(data.id);
			$('#editName').val(data.name);
			$('#editDescription').val(data.description || '');
			$('#editEmail').val(data.email);

			// === TAMBAHAN: CENTANG CHECKBOX ROLE SESUAI BITMASK ===
	        // Uncheck semua dulu
	        $('.role-checkbox').prop('checked', false);

	        // Ambil nilai roles dari server
	        const userRoles = parseInt(data.roles || 0);

	        // Definisikan bitmask (HARUS SAMA DENGAN DI PHP!)
	        const ROLE_BACA_ARTIKEL     = 1;
	        const ROLE_EDIT_ARTIKEL     = 2;
	        const ROLE_PUBLISH_ARTIKEL  = 4;
	        const ROLE_TAMBAH_ARTIKEL   = 8;
	        const ROLE_HAPUS_ARTIKEL    = 16;
	        const ROLE_DETAIL_USER      = 32;
	        const ROLE_EDIT_USER        = 64;
	        const ROLE_AKTIFKAN_USER    = 128;
	        const ROLE_TAMBAH_USER      = 256;
	        const ROLE_HAPUS_USER       = 512;
	        const ROLE_ATUR_ROLE        = 1024;
	        const ROLE_SEMUA            = 2047;

	        // Centang sesuai bit yang aktif
	        if (userRoles & ROLE_BACA_ARTIKEL)     $('#role_1').prop('checked', true);
	        if (userRoles & ROLE_EDIT_ARTIKEL)     $('#role_2').prop('checked', true);
	        if (userRoles & ROLE_PUBLISH_ARTIKEL)  $('#role_4').prop('checked', true);
	        if (userRoles & ROLE_TAMBAH_ARTIKEL)   $('#role_8').prop('checked', true);
	        if (userRoles & ROLE_HAPUS_ARTIKEL)    $('#role_16').prop('checked', true);
	        if (userRoles & ROLE_DETAIL_USER)      $('#role_32').prop('checked', true);
	        if (userRoles & ROLE_EDIT_USER)        $('#role_64').prop('checked', true);
	        if (userRoles & ROLE_AKTIFKAN_USER)    $('#role_128').prop('checked', true);
	        if (userRoles & ROLE_TAMBAH_USER)      $('#role_256').prop('checked', true);
	        if (userRoles & ROLE_HAPUS_USER)       $('#role_512').prop('checked', true);
	        if (userRoles & ROLE_ATUR_ROLE)        $('#role_1024').prop('checked', true);
	        if (userRoles === ROLE_SEMUA)          $('#role_2047').prop('checked', true);

	        // Buka modal

				$('#editModal').modal('show');
			},
			error: () => showToast('Gagal memuat edit')
		});
	});

	$('#editForm').on('submit', function (e) {
		e.preventDefault();

		const formData = $(this).serialize(); // id=1&name=John&description=Test
		console.log('POST DATA:', formData); // CEK DI CONSOLE

		$.ajax({
			url: `${API_URL}users.php?token=${API_TOKEN}&action=edit`,
			method: 'POST',
			data: formData,
			dataType: 'json',
			xhrFields: { withCredentials: true },
			success: function (res) {
				if (res.error) {
					console.error('EDIT FAILED:', res.error);
					showToast('Error: ' + res.error, 'danger');
					return;
				}
				showToast('Berhasil diperbarui!', 'success');
				$('#editModal').modal('hide');
				loadUsers(currentPage, searchQuery);
			},
			error: function (xhr) {
				console.error('EDIT FAILED:', xhr.responseText);
				showToast('Gagal update: ' + xhr.status + '<br>' + xhr.responseText);
			}
		});
	});

	$('#detailModal').on('shown.bs.modal', function () {
		$(this).attr('aria-hidden', 'false');
	});
	$('#detailModal').on('hidden.bs.modal', function () {
		$(this).attr('aria-hidden', 'true');
	});

	$(document).on('click', '.delete-btn', function () {
		const id = $(this).data('id');
		if (!confirm('Yakin hapus user ini?')) return;

		$.ajax({
			url: `${API_URL}users.php?token=${API_TOKEN}&action=delete&id=${id}`,
			method: 'GET',
			dataType: 'json',
			xhrFields: { withCredentials: true },
			success: res => {
				if (res.error) return showToast(res.message || res.error, 'danger');
				showToast('User dihapus!', 'info');
				loadUsers(currentPage, searchQuery);
			},
			error: () => showToast('Error menghapus user', 'danger')
		});
	});

	$(document).on('click', '#resetDb', function () {
		if (!confirm('Yakin reset semua data? Akan diisi 10 user baru.')) return;
		$.get(`${API_URL}users.php?token=${API_TOKEN}&action=reset&ngen=10`, res => {
			showToast(res.message, 'info');
			loadUsers(1);
		});
	});

	// === MULAI ===
	loadUsers(1);
});
