<?php
defined('APP_ROOT') || exit;
$pageTitle   = 'Editorial Advisory Board';
$activeNav   = 'editorial-advisory-board';
$breadcrumbs = [['About', url('about')], ['Editorial Advisory Board', null]];
require APP_ROOT . '/includes/header.php';

// Names and affiliations as published on the original site.
$members = [
    ['Prof. (Dr.) N. R. Madhava Menon', 'Chancellor, Guru Ghasidas Central University, Chhattisgarh'],
    ['Prof. (Dr.) J. Prabhash', 'Formerly Pro Vice-Chancellor, University of Kerala (Vice-Chairman)'],
    ['Dr. Bhikhu Parekh', 'Professor of Political Theory, Dept. of Politics, The University of Hull, U.K.'],
    ['Dr. Dean E. McHenry Jr.', 'Professor Emeritus, Claremont Graduate University, California, USA'],
    ['Dr. M. V. Naidu', 'Professor of Political Science, Brandon University, Manitoba, Canada'],
    ['Dr. John Hickman', 'Professor of Govt., Evans School of Humanities and Social Sciences, Dept. of Government and International Studies, Berry College, Georgia, USA'],
    ['Dr. Jamal Khan', 'Professor, Dept. of Management Studies, Faculty of Social Sciences, The University of The West Indies, Barbados'],
    ['Dr. Muhammad R. Azmi', 'Formerly Director, ASC, QAU, Islamabad [Homebush, NSW 2140, Australia]'],
    ['Dr. Rasul Bakhsh Rais', 'Director, Area Study Centre, Quaid-i-Azam University, Islamabad'],
    ['Dr. Jan Capek', 'Professor, Faculty of Economics and Public Admn., University of Pardubice, Czech Republic'],
    ['Dr. Illona Obrsalova', 'Professor, Faculty of Economics and Management, University of Pardubice, Czech Republic'],
    ['Dr. G. Gopa Kumar', 'Vice-Chancellor, Central University of Kerala, Kasargode'],
    ['Dr. K. Jayaprasad', 'Pro-Vice Chancellor and Dean, School of Cultural Studies, Central University of Kerala, Kasargode'],
    ['Dr. Suresh Jnaneswaran', 'Dean, Faculty of Social Sciences, University of Kerala'],
    ['Dr. R. K. Sapru', 'Formerly Professor and Chairman, Department of Public Administration, Punjab University'],
    ['Dr. L. S. Rathore', 'Formerly Vice-Chancellor, JNV University, Jodhpur'],
    ['Dr. B. S. Bhargava', 'Chairman, Asian Institute of Development Research (AIDR)'],
    ['Dr. K. K. N. Kurup', 'Formerly Vice-Chancellor, University of Calicut'],
    ['Dr. D. Gopal', 'Professor of Political Science, Faculty of Social Sciences, Indira Gandhi National Open University (IGNOU), New Delhi'],
    ['Dr. Gopal P. Agarwal', 'Professor and Head, Dept. of Bio-Chemical Engg. and Bio-Technology, IIT, Delhi'],
    ['Dr. T. R. Sree Krishnan', 'Professor, Dept. of Bio-Chemical Engg. and Bio-Technology, IIT, Delhi'],
    ['Dr. T. M. Radhakrishnan', 'Professor of Biochemistry, Department of Biotechnology, Andhra University, Visakhapatnam'],
    ['Dr. Azhar Kazmi', 'Professor and Dean, Faculty of Management Studies and Research, Aligarh Muslim University'],
    ['Dr. Mansoor Ali', 'Professor and Dean, Management & Research, Integral University, Lucknow'],
    ['Dr. S. K. Singh', 'Formerly Professor & Head, Centre for Panchayati Raj, National Institute of Rural Development, Hyderabad'],
    ['Dr. L. R. Kulkshrestha', 'Formerly Dean, Faculty of Management and Economics, Dayal Bagh Educational Institute, Agra'],
    ['Dr. Zhiyi Chen', 'Associate Chief Physician, Dept. of Medical Imaging Center, The First Affiliated Hospital, Jinan University, Guangzhou, People’s Republic of China'],
    ['Dr. Thomas Pantham', 'Formerly Professor of Political Science, MS University of Baroda'],
    ['Dr. M. S. John', 'Dean, School of Global Studies, Central University of Kerala'],
    ['Dr. George Mathew', 'Director, Institute of Social Sciences, New Delhi'],
    ['Dr. Asok Kumar Mukhopadhyay', 'Formerly Professor of Political Science, IIPA, New Delhi'],
    ['Dr. Saleem Kidwai', 'Professor, Center for American Studies, JNU, New Delhi'],
    ['Dr. P. D. Sharma', 'Professor, Dept. of Political Science, University of Kurukshetra'],
    ['Dr. P. Pushpangadan', 'Formerly Director, National Botanical Research Institute, Lucknow'],
    ['Dr. Ramesh K. Arora', 'Formerly Professor and Dean of Public Administration, University of Rajasthan'],
    ['Dr. Umesh C. Vashishtha', 'Professor and Head, Department of Education, University of Lucknow'],
    ['Dr. M. Sarngadharan', 'Dean, Faculty of Commerce, University of Kerala'],
    ['Dr. Balaram Bhattacharyya', 'Dept. of Computer & System Sciences, Visva-Bharati University, Santiniketan, West Bengal'],
    ['Dr. Dilip Mohite', 'Formerly Professor and Head, Dept. of Political Science, MS University of Baroda'],
    ['Dr. Predeep P.', 'Professor of Physics & Head, Dept. of Science and Humanities, NIT, Calicut'],
    ['Dr. G. Palanithurai', 'Professor and Head, Dept. of Political Sciences & Development Administration, The Gandhigram Rural Institute, Dindigul, Tamil Nadu'],
    ['Dr. N. K. Bhaskaran', 'Formerly Professor and Head of Political Science, University of Kerala'],
    ['Dr. Jagdeep Kaur', 'Chairperson, Dept. of Biotechnology, Panjab University, Chandigarh'],
    ['Dr. Kunthala Jayaraman', 'Professor and Head, Dept. of Bio-Technology, Anna University, Chennai'],
    ['Dr. A. Thulaseedharan', 'Deputy Director (Bio-Technology), Rubber Research Institute, Govt. of India, Kottayam'],
    ['Dr. M. Umapathy', 'Formerly Professor of Political Science, University of Mysore'],
    ['Dr. E. A. Narayana', 'Professor & Head, Dept. of Politics & Public Admn., Andhra University'],
    ['Dr. N. K. Jha', 'Dean, Faculty of Social Sciences, Pondicherry University'],
    ['Dr. Santosh Kumar', 'Chair Professor, Centre for Public Policy, Foundation for Liberal and Management Education (FLAME University), Pune'],
    ['Dr. M. A. Hussain', 'Formerly Professor and Head, Department of Political Science and Public Administration, S.V. University, Tirupati'],
    ['Dr. Midatala Rani', 'Professor, Dept. of Studies in Political Science, University of Mysore'],
    ['Dr. K. S. Pavithran', 'Professor and Head, Department of Political Science, University of Calicut'],
    ['Dr. G. Ram Reddy', 'Professor, Dept. of Political Science, Osmania University, Hyderabad'],
    ['Dr. S. N. Ambedkar', 'Dean, Faculty of Social Sciences, Central University of Rajasthan'],
    ['Dr. Herbans Patel', 'Formerly Professor and Head, Department of Political Science, Sardar Patel University, Gujarat'],
];
?>
<section class="section">
    <div class="container">
        <p class="lead"><?= count($members) ?> distinguished scholars from India and abroad advise the journal.</p>
        <div class="people-grid">
            <?php foreach ($members as $m): ?>
                <article class="person-card">
                    <h3 class="person-name"><?= e($m[0]) ?></h3>
                    <p class="person-role"><?= e($m[1]) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
