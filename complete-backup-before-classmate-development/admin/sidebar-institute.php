<aside class="site-sidebar scrollbar-enabled" data-suppress-scroll-x="true">
            <!-- User Details -->
            <div class="side-user d-none">
                <div class="col-sm-12 text-center p-0 clearfix">
                    <div class="d-inline-block pos-relative mr-b-10">
                        <figure class="thumb-sm mr-b-0 user--online">
                            <img src="assets/demo/users/user1.jpg" class="rounded-circle" alt="">
                        </figure><a href="page-profile.html" class="text-muted side-user-link"><i class="feather feather-settings list-icon"></i></a>
                    </div>
                    <!-- /.d-inline-block -->
                    <div class="lh-14 mr-t-5"><a href="page-profile.html" class="hide-menu mt-3 mb-0 side-user-heading fw-500">Abhishek Kumar</a>
                        <br><small class="hide-menu">Admin</small>
                    </div>
                </div>
                <!-- /.col-sm-12 -->
            </div>
            <!-- /.side-user -->
            <!-- Call to Action -->
            
            <!-- Sidebar Menu -->
            <nav class="sidebar-nav">
                <ul class="nav in side-menu">
                    <li><a href="index.php"><i class="list-icon feather feather-user"></i><span class="hide-menu">Dashboard</span></a></li>
                    
                    <li class="menu-item-has-children"><a href="javascript:void(0);"><i class="list-icon feather feather-book"></i> <span class="hide-menu">Manage Acadmic</span></a>
                        <ul class="list-unstyled sub-menu">
                            <li><a href="board-list.php">Manage Board</a></li>
							<li><a href="comp-exam-list.php">Manage Comp-Exams</a></li>
							<li><a href="class-list.php">Manage Class</a></li>
							<li><a href="subject-list.php">Manage Subject </a></li>
							<li><a href="chapter-list.php">manage Chapter</a></li>
                    </ul>
                    </li>
                    <li class="menu-item-has-children"><a href="javascript:void(0);"><i class="list-icon feather feather-book"></i> <span class="hide-menu">My Contents</span></a>
                        <ul class="list-unstyled sub-menu">
                            <li><a href="notes-list.php">Manage Notes</a></li>
							<li><a href="test-list.php">Manage Test</a></li>
                            <li><a href="question-list.php">Manage Question</a></li>
                        </ul>
                    </li>
					<li class="menu-item-has-children"><a href="javascript:void(0);"><i class="list-icon feather feather-video"></i> <span class="hide-menu">Manage Video</span></a>
                        <ul class="list-unstyled sub-menu">
                            <li><a href="add-video.php">Add Video Tutorials</a>
                            </li>
                            <li><a href="video-list.php">Manage Video Tutorials</a>
                            </li>
                        </ul>
                    </li>
					<?php if (isInstitute()): // This menu will only be visible to Institutes ?>
					<li class="menu-item-has-children"><a href="javascript:void(0);"><i class="list-icon feather feather-user"></i> <span class="hide-menu">Manage Teachers</span></a>
						<ul class="list-unstyled sub-menu">
							<li><a href="institute-teacher-list.php">View Teachers</a></li>
							<li><a href="institute-add-teacher.php">Add Teacher</a></li>
						</ul>
					</li>
					<?php endif; ?>
					<li class="menu-item-has-children"><a href="javascript:void(0);"><i class="list-icon feather feather-users"></i> <span class="hide-menu">Manage Students</span></a>
                        <ul class="list-unstyled sub-menu">
                            <li><a href="add-student.php">Add Student</a>
                            </li>
                            <li><a href="my-students.php">Manage Student</a>
                            </li>
                        </ul>
                    </li>
					<li class="menu-item-has-children"><a href="javascript:void(0);"><i class="list-icon feather feather-pie-chart"></i> <span class="hide-menu">Manage O-test</span></a>
                        <ul class="list-unstyled sub-menu">
                            <li><a href="open-test-list.php">Open Tests</a>
                            </li>
                            <li><a href="add-edit-open-test.php">Add Open Test</a>
                            </li>
							<li><a href="manage-open-test-questions.php">Add Questions</a>
                            </li>
							<li><a href="view-open-test-attempts.php">View Results</a>
                            </li>
                        </ul>
                    </li>
					
					
                </ul>
                <!-- /.side-menu -->
            </nav>
            <!-- /.sidebar-nav -->
        </aside>

