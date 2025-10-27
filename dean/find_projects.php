<?php
// 1. Include Auth Check FIRST
require_once '../includes/auth_check.php';
auth_check(['dean']); // Allow Dean

// 2. Include DB connection
require_once '../config/db.php';

// --- Get Filter Values ---
$filter_faculty_id = $_GET['faculty_id'] ?? null;
$filter_dept_id = $_GET['department_id'] ?? null;
$filter_type = $_GET['type'] ?? null; // 'Normal' or 'Confidential'
$search_term = $_GET['search'] ?? null;


// --- Dean's Specific Filters ---
$dean_faculty_id = $_SESSION['faculty_id'] ?? null; // NULL if Super-Dean
$is_super_dean = is_null($dean_faculty_id);

// If Normal Dean, force filter by their faculty
if (!$is_super_dean) {
    $filter_faculty_id = $dean_faculty_id;
}

// --- Fetch Filter Options ---
$faculties = [];
$departments = [];

// Fetch Faculties (Only needed for Super-Dean filter dropdown)
if ($is_super_dean) {
    $fac_result = $conn->query("SELECT id, name FROM faculties ORDER BY name");
    while ($row = $fac_result->fetch_assoc()) $faculties[] = $row;
} elseif ($dean_faculty_id) {
    // Fetch just the Dean's faculty if they are not super-dean (for consistency)
    $fac_stmt = $conn->prepare("SELECT id, name FROM faculties WHERE id = ?");
    if ($fac_stmt) {
        $fac_stmt->bind_param("i", $dean_faculty_id);
        $fac_stmt->execute();
        $fac_result = $fac_stmt->get_result();
         if ($fac_row = $fac_result->fetch_assoc()) {
            $faculties[] = $fac_row; // Should be just one
         }
        $fac_stmt->close();
    }
}


// Fetch Departments (filtered by selected faculty or Dean's faculty)
$dept_sql = "SELECT id, name, faculty_id FROM departments";
$dept_params = [];
$dept_types = '';
if (!$is_super_dean) {
    $dept_sql .= " WHERE faculty_id = ?"; // Normal dean sees only their faculty's depts
    $dept_params[] = $dean_faculty_id;
    $dept_types = 'i';
} elseif (!empty($filter_faculty_id)) {
     $dept_sql .= " WHERE faculty_id = ?"; // Super-dean filtering by faculty
     $dept_params[] = $filter_faculty_id;
     $dept_types = 'i';
}
$dept_sql .= " ORDER BY name";

$dept_stmt = $conn->prepare($dept_sql);
if ($dept_stmt) {
    if (!empty($dept_params)) {
        $dept_stmt->bind_param($dept_types, ...$dept_params);
    }
    $dept_stmt->execute();
    $dept_result = $dept_stmt->get_result();
    while ($row = $dept_result->fetch_assoc()) {
        $departments[] = $row;
    }
    $dept_stmt->close();
}


// --- Fetch Projects based on Filters ---
$projects_data = [];
$project_sql = "SELECT p.id, p.title, p.description, p.requirements, p.type, p.project_password, p.image_path, p.syndicate_id,
                       f.name AS faculty_name, d.name AS department_name
                FROM projects p
                LEFT JOIN faculties f ON p.faculty_id = f.id
                LEFT JOIN departments d ON p.department_id = d.id
                WHERE p.status != 'New'"; // Show only projects that have been allotted

$params = [];
$types = '';

// Apply Dean's faculty filter if applicable
if (!$is_super_dean) {
     $project_sql .= " AND p.faculty_id = ?";
     $params[] = $dean_faculty_id;
     $types .= 'i';
} elseif (!empty($filter_faculty_id)) { // Super-dean filter
    $project_sql .= " AND p.faculty_id = ?";
    $params[] = $filter_faculty_id;
    $types .= 'i';
}

if (!empty($filter_dept_id)) {
     $project_sql .= " AND p.department_id = ?";
     $params[] = $filter_dept_id;
     $types .= 'i';
}
if (!empty($filter_type)) {
     $project_sql .= " AND p.type = ?";
     $params[] = $filter_type;
     $types .= 's';
}
if (!empty($search_term)) {
    // Search in title or description
    $project_sql .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $like_term = "%" . $search_term . "%";
    $params[] = $like_term;
    $params[] = $like_term;
    $types .= 'ss';
}

$project_sql .= " ORDER BY p.title";

$project_stmt = $conn->prepare($project_sql);
if ($project_stmt) {
    if (!empty($params)) {
        $project_stmt->bind_param($types, ...$params);
    }
    $project_stmt->execute();
    $project_result = $project_stmt->get_result();

    while ($project = $project_result->fetch_assoc()) {
        $project_id = $project['id'];
        $project_syndicate_id = $project['syndicate_id']; // Get syndicate ID directly

        $projects_data[$project_id] = $project;
        $projects_data[$project_id]['documents'] = [];
        $projects_data[$project_id]['presentations'] = [];

        // Fetch Approved Documents only if project is assigned to a syndicate
        if ($project_syndicate_id) {
            $doc_sql = "SELECT pd.id, pd.file_name, dc.name AS category_name
                        FROM project_documents pd
                        JOIN document_categories dc ON pd.category_id = dc.id
                        WHERE pd.project_id = ?
                        AND pd.status = 'Approved'";
             $doc_stmt = $conn->prepare($doc_sql);
             if ($doc_stmt) {
                 $doc_stmt->bind_param("i", $project_id);
                 $doc_stmt->execute();
                 $doc_result = $doc_stmt->get_result();
                 while ($doc = $doc_result->fetch_assoc()) {
                     $projects_data[$project_id]['documents'][] = $doc;
                 }
                 $doc_stmt->close();
             } else {
                  error_log("Error preparing document query: " . $conn->error);
             }

            // Fetch Approved Presentations
            $pres_sql = "SELECT pa.id, pa.file_name, tp.topic
                         FROM presentation_allotments pa
                         JOIN technical_presentations tp ON pa.presentation_id = tp.id
                         WHERE pa.syndicate_id = ?
                         AND pa.status = 'Approved'";
            $pres_stmt = $conn->prepare($pres_sql);
            if ($pres_stmt) {
                $pres_stmt->bind_param("i", $project_syndicate_id);
                $pres_stmt->execute();
                $pres_result = $pres_stmt->get_result();
                while ($pres = $pres_result->fetch_assoc()) {
                    $projects_data[$project_id]['presentations'][] = $pres;
                }
                $pres_stmt->close();
            } else {
                error_log("Error preparing presentation query: " . $conn->error);
            }
        }
    }
    $project_stmt->close();
} else {
     error_log("Error preparing project query: " . $conn->error);
}


// 3. Include Header
$page_title = "Find Projects";
require_once '../includes/header.php';
?>

<style>
/* Marketing Card Styles - Small */
.project-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.8rem;
}
.project-card {
    background: var(--bg-glass);
    border: 1px solid var(--border-color);
    border-radius: 6px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: all 0.3s ease;
    position: relative;
    cursor: pointer; /* Indicate it's clickable */
}
.project-card:hover { transform: translateY(-2px); box-shadow: 0 3px 10px rgba(0, 245, 212, 0.06); }
.project-image img {
    width: 100%;
    height: 80px;
    object-fit: cover;
    border-bottom: 1px solid var(--border-color);
}
.project-image .no-image {
    width: 100%;
    height: 80px;
    background-color: var(--bg-dark-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-secondary);
    font-size: 0.7rem;
    font-style: italic;
    border-bottom: 1px solid var(--border-color);
}
.project-details {
    padding: 0.5rem 0.7rem;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
    min-height: 90px;
}
.project-details h3 {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--primary-accent);
    margin-bottom: 0.1rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.project-meta {
    font-size: 0.65rem;
    color: var(--text-secondary);
    margin-bottom: 0.3rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.project-description {
    color: var(--text-secondary);
    font-size: 0.75rem;
    line-height: 1.2;
    margin-bottom: 0.4rem;
    flex-grow: 1;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}
.project-downloads h5 {
    font-size: 0.75rem;
    color: var(--text-primary);
    margin-bottom: 0.3rem;
    border-top: 1px solid var(--border-color);
    padding-top: 0.4rem;
    margin-top: 0.4rem;
}
.project-downloads ul { list-style: none; padding-left: 0; margin: 0; max-height: 40px; overflow-y: auto; }
.project-downloads li {
    margin-bottom: 0.15rem;
    font-size: 0.7rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.download-link { color: var(--primary-accent); text-decoration: none; transition: color 0.3s ease; }
.download-link:hover { color: var(--text-primary); }
.download-link i { margin-right: 0.2rem; }
.download-link .fa-lock { margin-left: 0.2rem; color: var(--secondary-accent); }

/* Modal Styles */
.modal-backdrop { position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; }
.modal-content { width: 100%; max-width: 400px; margin: 1rem; animation: fadeIn 0.3s; } /* Password modal */
.modal-close { float: right; font-size: 1.5rem; font-weight: bold; cursor: pointer; line-height: 1; }
#password-error { color: var(--secondary-accent); font-size: 0.9rem; margin-top: 0.5rem; display: none; }

/* Filter Styles */
.filter-container { background: var(--bg-glass); border: 1px solid var(--border-color); border-radius: 12px; padding: 1rem 1.5rem; margin-bottom: 2rem; display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-end; }
.filter-group { flex: 1; min-width: 150px; }
.filter-group label { display: block; margin-bottom: 0.4rem; font-size: 0.85rem; color: var(--text-secondary); }
.filter-container .btn-submit, .filter-container .btn-action { padding: 0.6rem 1.2rem; font-size: 0.9rem;}
.search-input { padding: 0.6rem 1rem; background: rgba(0, 0, 0, 0.2); border: 1px solid var(--border-color); border-radius: 8px; color: var(--text-primary); font-size: 0.9rem; width: 100%; }

/* Project Details Modal Styles */
#project-details-modal .modal-content {
    max-width: 700px; max-height: 80vh; display: flex; flex-direction: column;
}
#project-details-modal .card-content { overflow-y: auto; padding-right: 0.5rem; }
#details-modal-image img, #details-modal-image .no-image-modal { width: 100%; max-height: 250px; object-fit: contain; border-radius: 6px; margin-bottom: 1rem; background-color: var(--bg-dark-secondary); }
#details-modal-image .no-image-modal { height: 150px; display: flex; align-items: center; justify-content: center; color: var(--text-secondary); font-style: italic; font-size: 0.9rem; }
#details-modal-title { font-size: 1.5rem; color: var(--primary-accent); margin-bottom: 0.5rem; }
#details-modal-meta { font-size: 0.9rem; color: var(--text-secondary); margin-bottom: 1rem; }
#details-modal-desc h5, #details-modal-req h5, #details-modal-files h5 { font-size: 1rem; color: var(--text-primary); margin-top: 1.5rem; margin-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.3rem; }
#details-modal-desc p, #details-modal-req p { font-size: 0.95rem; color: var(--text-secondary); line-height: 1.6; }
#details-modal-files ul { list-style: none; padding: 0; margin: 0; }
#details-modal-files li { margin-bottom: 0.5rem; font-size: 0.9rem; }
</style>

<h1 class="page-header">Find Projects & Documents</h1>

<!-- Filter Form -->
<div class="filter-container">
    <form action="" method="GET" id="filter-form" style="display: contents;">
        <?php if ($is_super_dean): // Only show faculty filter for Super-Dean ?>
        <div class="filter-group">
            <label for="faculty_id">Faculty</label>
            <select name="faculty_id" id="faculty_id" class="form-control" onchange="filterDepartments()">
                <option value="">-- All --</option>
                <?php foreach ($faculties as $fac): ?>
                    <option value="<?php echo $fac['id']; ?>" <?php echo ($filter_faculty_id == $fac['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($fac['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>

        <div class="filter-group">
            <label for="department_id">Department</label>
            <select name="department_id" id="department_id" class="form-control" <?php echo empty($filter_faculty_id) && $is_super_dean ? 'disabled' : ''; ?>>
                 <option value="">-- All --</option>
                 <?php foreach ($departments as $dept): ?>
                     <option value="<?php echo $dept['id']; ?>" class="dept-option faculty-<?php echo $dept['faculty_id']; ?>"
                             <?php echo ($filter_dept_id == $dept['id']) ? 'selected' : ''; ?>
                             style="<?php
                                        $facultyToShow = $filter_faculty_id; // Super-dean's selection
                                        if (!$is_super_dean) $facultyToShow = $dean_faculty_id; // Normal dean's fixed faculty
                                        echo ($facultyToShow && $facultyToShow != $dept['faculty_id']) ? 'display: none;' : ''; ?>">
                        <?php echo htmlspecialchars($dept['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-group">
             <label for="type">Project Type</label>
             <select name="type" id="type" class="form-control">
                 <option value="">-- All Types --</option>
                 <option value="Normal" <?php echo ($filter_type == 'Normal') ? 'selected' : ''; ?>>Normal</option>
                 <option value="Confidential" <?php echo ($filter_type == 'Confidential') ? 'selected' : ''; ?>>Confidential</option>
             </select>
        </div>

        <div class="filter-group" style="flex-grow: 2;">
             <label for="search">Search Title/Desc</label>
             <input type="text" name="search" id="search" class="search-input"
                    value="<?php echo htmlspecialchars($search_term ?? ''); ?>" placeholder="Enter keywords...">
        </div>

        <button type="submit" class="btn-submit">Filter</button>
        <!-- Corrected reset link for Dean -->
        <a href="find_projects.php" class="btn-action">Reset</a>
    </form>
</div>


<!-- Project Grid -->
<div class="project-grid">
    <?php if (empty($projects_data)): ?>
        <p style="color: var(--text-secondary); text-align: center; grid-column: 1 / -1;">
            No projects found matching your criteria.
        </p>
    <?php else: ?>
        <?php foreach ($projects_data as $project_id => $project): ?>
            <?php
                // Prepare data for the modal
                $js_project_data = htmlspecialchars(json_encode([
                    'id' => $project['id'], 'title' => $project['title'],
                    'description' => $project['description'] ?? '', 'requirements' => $project['requirements'] ?? '',
                    'type' => $project['type'], 'image_path' => $project['image_path'],
                    'faculty_name' => $project['faculty_name'] ?? 'N/A', 'department_name' => $project['department_name'] ?? 'N/A',
                    'documents' => $project['documents'], 'presentations' => $project['presentations']
                ]), ENT_QUOTES, 'UTF-8');
                 // Image path logic
                $display_image_path = ''; $image_exists = false;
                if (!empty($project['image_path'])) {
                     $relative_path = str_replace('../', '', $project['image_path']);
                     $display_image_path = '/mceme_portal/' . $relative_path;
                     $image_exists = file_exists($project['image_path']);
                }
            ?>
            <div class="project-card" onclick='showProjectDetails(<?php echo $js_project_data; ?>)'>
                 <div class="project-image">
                    <?php if ($image_exists): ?>
                        <img src="<?php echo htmlspecialchars($display_image_path); ?>" alt="<?php echo htmlspecialchars($project['title']); ?>">
                    <?php else: ?>
                         <div class="no-image">No Image Available</div>
                    <?php endif; ?>
                </div>
                <div class="project-details">
                    <h3 title="<?php echo htmlspecialchars($project['title']); ?>"><?php echo htmlspecialchars($project['title']); ?></h3>
                    <p class="project-meta">
                        <?php echo htmlspecialchars($project['faculty_name'] ?? 'N/A'); ?> /
                        <?php echo htmlspecialchars($project['department_name'] ?? 'N/A'); ?>
                    </p>
                    <p class="project-description" title="<?php echo htmlspecialchars($project['description'] ?? ''); ?>">
                        <?php echo nl2br(htmlspecialchars($project['description'] ?? 'No description provided.')); ?>
                    </p>
                    <div class="project-downloads">
                        <h5>
                             <?php if ($project['type'] == 'Confidential'): ?>
                                <i class="fas fa-lock" style="color: var(--secondary-accent); margin-right: 0.3rem;" title="Confidential Project"></i>
                            <?php endif; ?>
                            Approved Files
                        </h5>
                        <?php if (empty($project['documents']) && empty($project['presentations'])): ?>
                            <p style="font-size: 0.7rem; color: var(--text-secondary); font-style: italic;">No approved files.</p>
                        <?php else: ?>
                            <ul>
                                <?php foreach ($project['documents'] as $doc): ?>
                                    <li title="<?php echo htmlspecialchars($doc['category_name'] . ': ' . $doc['file_name']); ?>">
                                        <a href="#" class="download-link"
                                           onclick="event.stopPropagation(); requestDownload('document', <?php echo $doc['id']; ?>, '<?php echo $project['type']; ?>')">
                                           <i class="fas fa-file-alt"></i>
                                           <?php echo htmlspecialchars($doc['category_name'] . ': ' . $doc['file_name']); ?>
                                           <?php if ($project['type'] == 'Confidential') echo '<i class="fas fa-lock"></i>'; ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                                <?php foreach ($project['presentations'] as $pres): ?>
                                     <li title="<?php echo htmlspecialchars($pres['topic'] . ': ' . $pres['file_name']); ?>">
                                        <a href="#" class="download-link"
                                            onclick="event.stopPropagation(); requestDownload('presentation', <?php echo $pres['id']; ?>, '<?php echo $project['type']; ?>')">
                                           <i class="fas fa-chalkboard-teacher"></i>
                                           <?php echo htmlspecialchars($pres['topic'] . ': ' . $pres['file_name']); ?>
                                            <?php if ($project['type'] == 'Confidential') echo '<i class="fas fa-lock"></i>'; ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Password Modal (for downloads) -->
<div id="password-modal" class="modal-backdrop">
    <div class="modal-content card">
        <div class="card-header">
            Enter Project Password
            <span class="modal-close" onclick="hidePasswordModal()">&times;</span>
        </div>
        <form id="password-form" action="../download.php" method="POST" target="_blank">
            <div class="card-content">
                <p style="color: var(--text-secondary); margin-bottom: 1rem;">This project is confidential. Please enter the password to download the file.</p>
                <input type="hidden" id="modal-download-type" name="type" value="">
                <input type="hidden" id="modal-download-id" name="id" value="">
                <div class="form-group">
                    <label for="modal-password">Password</label>
                    <input type="password" id="modal-password" name="password" class="form-control" required>
                    <p id="password-error">Incorrect password. Please try again.</p>
                </div>
                <button type="submit" class="btn-submit" style="width: 100%; margin-top: 1rem;">Download File</button>
            </div>
        </form>
    </div>
</div>

<!-- Project Details Modal -->
<div id="project-details-modal" class="modal-backdrop">
    <div class="modal-content card">
        <div class="card-header">
            Project Details
            <span class="modal-close" onclick="hideProjectDetailsModal()">&times;</span>
        </div>
        <div class="card-content">
            <div id="details-modal-image"></div>
            <h3 id="details-modal-title"></h3>
            <p id="details-modal-meta"></p>
            <div id="details-modal-desc"><h5>Description:</h5><p></p></div>
            <div id="details-modal-req"><h5>Requirements / Scope:</h5><p></p></div>
            <div id="details-modal-files"><h5>Approved Files:</h5><ul></ul></div>
        </div>
    </div>
</div>

<script>
function requestDownload(type, id, projectType) {
    event.preventDefault(); event.stopPropagation();
    document.getElementById('password-error').style.display = 'none';
    document.getElementById('modal-password').value = '';
    if (projectType === 'Confidential') {
        document.getElementById('modal-download-type').value = type;
        document.getElementById('modal-download-id').value = id;
        document.getElementById('password-modal').style.display = 'flex';
    } else {
        window.open(`../download.php?type=${type}&id=${id}`, '_blank');
    }
}
function hidePasswordModal() { document.getElementById('password-modal').style.display = 'none'; }

// Project Details Modal Functions
const detailsModal = document.getElementById('project-details-modal');
const detailsImage = document.getElementById('details-modal-image');
const detailsTitle = document.getElementById('details-modal-title');
const detailsMeta = document.getElementById('details-modal-meta');
const detailsDesc = document.getElementById('details-modal-desc').querySelector('p');
const detailsReq = document.getElementById('details-modal-req').querySelector('p');
const detailsFilesList = document.getElementById('details-modal-files').querySelector('ul');

function showProjectDetails(projectData) {
    let imageHtml = '<div class="no-image-modal">No Image Available</div>';
    if (projectData.image_path) {
         let imgRelPath = projectData.image_path.replace('../', '');
         let imgSrc = `/mceme_portal/${imgRelPath}`;
         if (imgRelPath.startsWith('uploads/images/')) { imageHtml = `<img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(projectData.title)}">`; }
    }
    detailsImage.innerHTML = imageHtml;
    detailsTitle.textContent = projectData.title;
    detailsMeta.textContent = `${projectData.faculty_name} / ${projectData.department_name}`;
    detailsDesc.innerHTML = projectData.description ? projectData.description.replace(/\n/g, '<br>') : 'N/A';
    detailsReq.innerHTML = projectData.requirements ? projectData.requirements.replace(/\n/g, '<br>') : 'N/A';
    detailsFilesList.innerHTML = '';
    let fileFound = false;
    if (projectData.documents && projectData.documents.length > 0) {
        fileFound = true;
        projectData.documents.forEach(doc => {
            const li = document.createElement('li'); li.setAttribute('title', `${doc.category_name}: ${doc.file_name}`);
            li.innerHTML = `<a href="#" class="download-link" onclick="event.stopPropagation(); requestDownload('document', ${doc.id}, '${projectData.type}')"><i class="fas fa-file-alt"></i> ${escapeHtml(doc.category_name + ': ' + doc.file_name)} ${projectData.type === 'Confidential' ? '<i class="fas fa-lock"></i>' : ''}</a>`;
            detailsFilesList.appendChild(li);
        });
    }
     if (projectData.presentations && projectData.presentations.length > 0) {
        fileFound = true;
         projectData.presentations.forEach(pres => {
            const li = document.createElement('li'); li.setAttribute('title', `${pres.topic}: ${pres.file_name}`);
            li.innerHTML = `<a href="#" class="download-link" onclick="event.stopPropagation(); requestDownload('presentation', ${pres.id}, '${projectData.type}')"><i class="fas fa-chalkboard-teacher"></i> ${escapeHtml(pres.topic + ': ' + pres.file_name)} ${projectData.type === 'Confidential' ? '<i class="fas fa-lock"></i>' : ''}</a>`;
            detailsFilesList.appendChild(li);
        });
    }
    if (!fileFound) { detailsFilesList.innerHTML = '<p style="font-size: 0.8rem; color: var(--text-secondary); font-style: italic;">No approved files available.</p>'; }
    detailsModal.style.display = 'flex';
}
function hideProjectDetailsModal() { detailsModal.style.display = 'none'; }
function escapeHtml(unsafe) { if (!unsafe) return ''; return unsafe.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;"); }

// Filter Logic
function filterDepartments() {
    const facultySelect = document.getElementById('faculty_id');
    const departmentSelect = document.getElementById('department_id');
    const selectedFacultyId = facultySelect ? facultySelect.value : '<?php echo $dean_faculty_id ?? ''; ?>';
    departmentSelect.disabled = !selectedFacultyId && <?php echo $is_super_dean ? 'true' : 'false'; ?>;
    const deptOptions = departmentSelect.querySelectorAll('.dept-option');
    deptOptions.forEach(option => {
        if (option.value === "") { option.style.display = ''; return; }
        if (!selectedFacultyId || option.classList.contains('faculty-' + selectedFacultyId)) { option.style.display = ''; } else { option.style.display = 'none'; }
    });
     if (departmentSelect.value !== "" && departmentSelect.options[departmentSelect.selectedIndex].style.display === 'none') { departmentSelect.value = ""; }
}
document.addEventListener('DOMContentLoaded', filterDepartments);

// Close modals if backdrop is clicked
window.onclick = function(event) {
  const passwordModal = document.getElementById('password-modal');
  const detailsModalElem = document.getElementById('project-details-modal');
  if (event.target == passwordModal) { hidePasswordModal(); }
  if (event.target == detailsModalElem) { hideProjectDetailsModal(); }
}
</script>

<?php
// 4. Include Footer
require_once '../includes/footer.php';
$conn->close();
?>

