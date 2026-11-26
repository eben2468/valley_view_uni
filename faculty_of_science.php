<?php
$pageTitle = "Faculty of Science - Valley View University";
$activePage = "academics";
?>

<?php include "includes/header.php"; ?>
<link rel="stylesheet" href="css/vvu-modern.css?v=2.4">

<style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes slowZoom {
        0% { transform: scale(1); }
        100% { transform: scale(1.1); }
    }
    @keyframes float {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-10px); }
        100% { transform: translateY(0px); }
    }
    .animate-slow-zoom { animation: slowZoom 20s linear infinite alternate; }
    .animate-fadeInUp { animation: fadeInUp 0.8s ease-out forwards; }
    .animate-float { animation: float 4s ease-in-out infinite; }
    
    .glass {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(15px);
        -webkit-backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.3);
    }
    .dark .glass {
        background: rgba(31, 41, 55, 0.85);
        border: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .card-hover { transition: all 0.4s ease; }
    .card-hover:hover { 
        transform: translateY(-15px);
        box-shadow: 0 40px 80px -20px rgba(0, 0, 0, 0.25);
    }
    
    .text-gradient {
        background: linear-gradient(to right, #fbbf24, #f59e0b);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
</style>

<main class="flex-grow bg-gray-50 dark:bg-gray-900">
    <!-- Hero Section (Inspired by core_values.php) -->
    <section class="relative min-h-[75vh] flex items-center overflow-hidden bg-gray-900">
        <div class="absolute inset-0 z-0">
            <img src="images/faculty_of_science_hero.png" 
                 alt="Faculty of Science" class="w-full h-full object-cover animate-slow-zoom opacity-60">
            <div class="absolute inset-0 bg-gradient-to-b from-blue-900/80 via-blue-900/40 to-gray-900"></div>
        </div>
        
        <div class="container relative z-10 py-32">
            <div class="max-w-7xl mx-auto text-center">
                <div class="inline-flex items-center gap-4 px-12 py-5 mb-12 rounded-full bg-white/10 backdrop-blur-md border border-white/20 animate-fadeInUp shadow-2xl">
                    <span class="w-4 h-4 rounded-full bg-yellow-400 animate-pulse"></span>
                    <span class="text-2xl md:text-3xl font-black tracking-widest uppercase text-yellow-400">Faculty of Science</span>
                </div>
                
                <h1 class="text-7xl sm:text-8xl md:text-9xl lg:text-[10rem] font-black leading-none tracking-tighter text-white mb-12 animate-fadeInUp drop-shadow-2xl" style="animation-delay: 0.1s;">
                    Innovate. <br>
                    <span class="text-5xl sm:text-6xl md:text-7xl lg:text-8xl font-semibold text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 via-yellow-200 to-yellow-500 block mt-6">Discover. Inspire.</span>
                </h1>
                
                <p class="text-2xl sm:text-3xl md:text-4xl text-white/90 leading-relaxed max-w-5xl mx-auto animate-fadeInUp font-bold drop-shadow-lg italic" style="animation-delay: 0.2s;">
                    "Shaping the future through scientific exploration and groundbreaking discovery at Valley View University."
                </p>
                
                <div class="mt-16 flex flex-wrap justify-center gap-6 animate-fadeInUp" style="animation-delay: 0.3s;">
                    <a href="#programs" class="px-12 py-6 bg-yellow-400 hover:bg-yellow-300 text-blue-900 text-2xl font-black rounded-2xl transition-all transform hover:scale-105 shadow-xl flex items-center gap-4">
                        <span class="material-symbols-outlined text-4xl">school</span>
                        Explore Programs
                    </a>
                    <a href="apply.php" class="px-12 py-6 bg-white/10 hover:bg-white/20 text-white text-2xl font-black rounded-2xl transition-all backdrop-blur-md border-2 border-white/30 transform hover:scale-105 shadow-xl flex items-center gap-4">
                        <span class="material-symbols-outlined text-4xl">how_to_reg</span>
                        Apply Now
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Introduction Section -->
    <section class="py-40 bg-white dark:bg-gray-900">
        <div class="container">
            <div class="max-w-7xl mx-auto">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-24 items-center">
                    <div class="animate-fadeInUp">
                        <div class="inline-flex items-center gap-5 px-10 py-4 mb-10 rounded-full bg-blue-600 shadow-lg">
                            <span class="material-symbols-outlined text-4xl text-yellow-400">science</span>
                            <span class="text-2xl font-black uppercase tracking-wider text-yellow-400">About the Faculty</span>
                        </div>
                        <h2 class="text-6xl md:text-7xl font-black text-gray-900 dark:text-white mb-10 leading-tight">
                            Excellence in <span class="text-blue-600">Scientific Education</span>
                        </h2>
                        <p class="text-3xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed mb-12">
                            The Faculty of Science (FOS) has a firm belief that students should have impeccable educational experience that encourages scholarship through the application of scientific knowledge in teaching, learning, and research.
                        </p>
                        <p class="text-3xl text-gray-600 dark:text-gray-400 font-medium leading-relaxed mb-12">
                            At FOS, we devote our time to promoting top-notch programmes, to develop highly skilled and globally-employable graduates. Our holistic education empowers our students in solving real-life problems and fulfilling the will of God.
                        </p>
                        <div class="flex items-center gap-8">
                            <div class="text-center">
                                <div class="text-6xl font-black text-blue-600 mb-2">20+</div>
                                <div class="text-xl font-bold text-gray-500 uppercase tracking-widest">Programs</div>
                            </div>
                            <div class="w-px h-16 bg-gray-200"></div>
                            <div class="text-center">
                                <div class="text-6xl font-black text-blue-600 mb-2">100%</div>
                                <div class="text-xl font-bold text-gray-500 uppercase tracking-widest">Commitment</div>
                            </div>
                        </div>
                    </div>
                    <div class="relative animate-fadeInUp" style="animation-delay: 0.2s;">
                        <div class="absolute -inset-4 bg-gradient-to-r from-blue-600 to-yellow-500 rounded-[4rem] blur-2xl opacity-20"></div>
                        <img src="https://images.unsplash.com/photo-1532094349884-543bc11b234d?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" 
                             alt="Science Lab" class="relative rounded-[4rem] shadow-2xl w-full h-[600px] object-cover">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Vision Section -->
    <section class="py-40 bg-gray-50 dark:bg-gray-950 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-[600px] h-[600px] bg-blue-600/10 rounded-full blur-[150px] -mr-72 -mt-72"></div>
        <div class="absolute bottom-0 left-0 w-[600px] h-[600px] bg-yellow-500/10 rounded-full blur-[150px] -ml-72 -mb-72"></div>
        
        <div class="container relative z-10">
            <div class="max-w-7xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-16">
                    <!-- Mission -->
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Mission</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Our Mission</div>
                        <p class="vm-feat-text">
                            To serve as an international center of excellence in the provision of high-quality holistic education, and professional training in computing sciences; as well as serve as a leading center for cutting-edge advanced research and development.
                        </p>
                    </div>
                    
                    <!-- Vision -->
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Vision</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Our Vision</div>
                        <p class="vm-feat-text">
                            To be the most preferred center of excellence in research in Applied Sciences producing precocious graduates who are critical thinkers and creative with high ethical and professional standards of service to God and humanity.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Departments Section -->
    <section class="py-40 bg-white dark:bg-gray-900">
        <div class="container">
            <div class="max-w-7xl mx-auto">
                <div class="text-center mb-24">
                    <h2 class="text-7xl md:text-8xl font-black text-gray-900 dark:text-white mb-8">
                        Our <span class="text-blue-600">Departments</span>
                    </h2>
                    <p class="text-3xl text-gray-600 dark:text-gray-400 font-medium max-w-4xl mx-auto">
                        The Faculty of Science is organized into specialized departments, each dedicated to excellence in their respective fields.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                    <!-- Computer Science -->
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Department</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Computer Science</div>
                        <p class="vm-feat-text">
                            Leading the way in software engineering, artificial intelligence, and advanced computing research.
                        </p>
                    </div>

                    <!-- Information Technology -->
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Department</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Information Technology</div>
                        <p class="vm-feat-text">
                            Empowering students with practical skills in network administration, cybersecurity, and digital systems.
                        </p>
                    </div>

                    <!-- Mathematical Science -->
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Department</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Mathematical Science</div>
                        <p class="vm-feat-text">
                            Fostering analytical thinking and problem-solving through mathematics, statistics, and economics.
                        </p>
                    </div>

                    <!-- Biomedical Equipment and Technology -->
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Department</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Biomedical Tech</div>
                        <p class="vm-feat-text">
                            Bridging the gap between engineering and medicine through advanced healthcare technology.
                        </p>
                    </div>

                    <!-- Nursing and Midwifery -->
                    <div class="vm-feat vm-feat--plain md:col-span-2">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Department</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Nursing and Midwifery</div>
                        <p class="vm-feat-text">
                            Training compassionate, clinically excellent nurses and midwives through accredited programmes recognised by the Nurses and Midwifery Council, Ghana.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Programs Section -->
    <section id="programs" class="py-40 bg-gray-50 dark:bg-gray-950">
        <div class="container">
            <div class="max-w-7xl mx-auto">
                <div class="text-center mb-24">
                    <h2 class="text-7xl md:text-8xl font-black text-gray-900 dark:text-white mb-8">
                        Academic <span class="text-blue-600">Programs</span>
                    </h2>
                    <p class="text-3xl text-gray-600 dark:text-gray-400 font-medium max-w-4xl mx-auto">
                        We offer a wide range of undergraduate and graduate programs designed to meet the demands of the modern world.
                    </p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
                    <!-- Graduate Programs -->
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Programmes</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Graduate</div>
                        <ul class="vm-feat-list">
                            <li><span class="vm-feat-list-text">PhD Computer Science</span></li>
                            <li><span class="vm-feat-list-text">MPhil Computer Science</span></li>
                            <li><span class="vm-feat-list-text">MSc Computer Science</span></li>
                        </ul>
                    </div>

                    <!-- Undergraduate Programs -->
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Programmes</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Undergraduate</div>
                        <ul class="vm-feat-list">
                            <li><span class="vm-feat-list-text">BSc Computer Science</span></li>
                            <li><span class="vm-feat-list-text">BSc Information Technology</span></li>
                            <li><span class="vm-feat-list-text">BSc Mathematics with Statistics</span></li>
                            <li><span class="vm-feat-list-text">BSc Mathematics with Economics</span></li>
                            <li><span class="vm-feat-list-text">BSc Business Information Systems</span></li>
                            <li><span class="vm-feat-list-text">BSc Bio-Medical Equipment Tech</span></li>
                            <li><span class="vm-feat-list-text">B.Sc General Nursing</span></li>
                            <li><span class="vm-feat-list-text">BSc Mental Health Nursing</span></li>
                            <li><span class="vm-feat-list-text">BSc Midwifery</span></li>
                        </ul>
                    </div>

                    <!-- Diploma Programs -->
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Programmes</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Diploma</div>
                        <ul class="vm-feat-list">
                            <li><span class="vm-feat-list-text">Diploma in Biomedical Equipment Tech</span></li>
                            <li><span class="vm-feat-list-text">Diploma in Information Technology</span></li>
                            <li><span class="vm-feat-list-text">Diploma in Computer Science</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose FOS Section (Suggested Content) -->
    <section class="py-40 bg-white dark:bg-gray-900">
        <div class="container">
            <div class="max-w-7xl mx-auto">
                <div class="text-center mb-24">
                    <h2 class="text-7xl md:text-8xl font-black text-gray-900 dark:text-white mb-8">
                        Why Choose <span class="text-blue-600">FOS?</span>
                    </h2>
                    <p class="text-3xl text-gray-600 dark:text-gray-400 font-medium max-w-4xl mx-auto">
                        Discover what sets the Faculty of Science at Valley View University apart.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Reason</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Cutting-edge Research</div>
                        <p class="vm-feat-text">
                            Engage in advanced research projects in emerging fields of science and technology.
                        </p>
                    </div>

                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Reason</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Holistic Education</div>
                        <p class="vm-feat-text">
                            Develop critical thinking and creative skills through our comprehensive curriculum.
                        </p>
                    </div>

                    <div class="vm-feat vm-feat--plain">
                        <div class="vm-feat-top"><span class="vm-feat-num" aria-hidden="true"></span><span class="vm-feat-tag" aria-hidden="true">Reason</span></div>
                        <div class="vm-feat-title" role="heading" aria-level="3">Faith Integration</div>
                        <p class="vm-feat-text">
                            Integrate faith and learning to exert a positive moral and professional influence.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="relative py-40 overflow-hidden">
        <div class="absolute inset-0 bg-blue-900"></div>
        <div class="absolute inset-0 opacity-10 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')]"></div>
        
        <div class="container relative z-10">
            <div class="max-w-7xl mx-auto text-center">
                <h2 class="text-7xl sm:text-8xl md:text-9xl lg:text-[10rem] font-black text-white mb-12 leading-tight">
                    Ready to <br><span class="text-4xl sm:text-5xl md:text-6xl lg:text-7xl text-yellow-400">Join Us?</span>
                </h2>
                <p class="text-4xl sm:text-5xl text-blue-100 mb-20 max-w-5xl mx-auto leading-relaxed font-medium">
                    Start your journey towards becoming a globally-employable science professional today.
                </p>
                <div class="flex flex-col sm:flex-row gap-10 justify-center">
                    <a href="apply.php" class="px-16 py-8 bg-yellow-400 hover:bg-yellow-300 text-blue-900 text-3xl font-bold rounded-[2rem] transition-all transform hover:scale-105 shadow-lg flex items-center justify-center gap-5">
                        <span class="material-symbols-outlined text-5xl text-blue-900">how_to_reg</span>
                        Apply Now
                    </a>
                    <a href="contact_us.php" class="px-16 py-8 bg-white/10 hover:bg-white/20 text-white text-3xl font-bold rounded-[2rem] transition-all backdrop-blur-md border-2 border-white/30 transform hover:scale-105 shadow-lg flex items-center justify-center gap-5">
                        <span class="material-symbols-outlined text-5xl text-white">support_agent</span>
                        Contact Us
                    </a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
