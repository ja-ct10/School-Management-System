@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="mb-2 mb-md-0">Dashboard</h1>

        <!-- Filters container -->
        <div class="d-flex flex-row flex-wrap gap-2 flex-md-nowrap">
            <!-- School Year -->
            <div class="flex-fill flex-md-auto m-1">
                <select id="filterSchoolYear" class="form-control form-control-sm w-100 w-md-auto">
                    <option value="All" {{ $selectedSchoolYear == 'All' ? 'selected' : '' }}>All School Years</option>
                    @foreach ($schoolYears as $sy)
                        <option value="{{ $sy->id }}" {{ $selectedSchoolYear == $sy->id ? 'selected' : '' }}>
                            {{ $sy->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Student Type -->
            <div class="flex-fill flex-md-auto m-1">
                <select id="filterIsNew" class="form-control form-control-sm w-100 w-md-auto">
                    <option value="All" {{ $selectedIsNew == 'All' ? 'selected' : '' }}>All Students</option>
                    <option value="1" {{ $selectedIsNew == '1' ? 'selected' : '' }}>New Enrollees</option>
                    <option value="0" {{ $selectedIsNew == '0' ? 'selected' : '' }}>Re-Enrollees</option>
                </select>
            </div>

            <!-- Grade Level -->
            <div class="flex-fill flex-md-auto m-1">
                <select id="filterGradeLevel" class="form-control form-control-sm w-100 w-md-auto">
                    <option value="All" {{ $selectedGradeLevel == 'All' ? 'selected' : '' }}>All Grades</option>
                    @foreach ($gradeLevels as $key => $name)
                        <option value="{{ $key }}" {{ $selectedGradeLevel == $key ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="content">
        <div class="container-fluid">

            <!-- Info Boxes -->
            <div class="row">
                <div class="col-12 col-sm-6 col-md-3 mb-2">
                    <div class="info-box">
                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-user-tie"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Parents</span>
                            <span class="info-box-number" id="totalParents">{{ $total_parents }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3 mb-2">
                    <div class="info-box">
                        <span class="info-box-icon bg-success elevation-1"><i class="fas fa-user-graduate"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Students</span>
                            <span class="info-box-number" id="totalStudents">{{ $total_students }}</span>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-3 mb-2">
                    <div class="info-box">
                        <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-user-graduate"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Enrolled</span>
                            <span class="info-box-number" id="totalEnrolled">0</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row mt-4">

                <!-- Enrollment Bar Chart -->
                <div class="col-12 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Enrollment Per Month</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-wrapper" style="height: 400px;">
                                <canvas id="enrollmentChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- New vs Re-Enrollees Pie Chart -->
                <div class="col-12 col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">New, Re-Enrollees & Not Enrolled</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-wrapper" style="height: 450px;">
                                <canvas id="enrollmentPieChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Paid vs Unpaid Pie Chart -->
                <div class="col-12 col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Paid vs Unpaid Students</h3>
                        </div>
                        <div class="card-body">
                            <div class="chart-wrapper" style="height: 450px;">
                                <canvas id="paymentPieChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
@stop

@section('js')
    {{-- Your chart scripts --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>
    
    <script>
        // Bar Chart
        let ctxBar = document.getElementById('enrollmentChart').getContext('2d');
        let enrollmentChart = new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [{
                    label: 'Number of Enrollments',
                    data: [],
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    datalabels: {
                        anchor: 'end',
                        align: 'end',
                        color: '#000',
                        font: {
                            weight: 'bold',
                            size: 20
                        }
                    },
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 20 // Legend text size
                            },
                            padding: 20
                        }
                    },
                    tooltip: {
                        bodyFont: {
                            size: 20 // Tooltip text size
                        },
                        titleFont: {
                            size: 25 // Tooltip title size
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            font: {
                                size: 16, // X-axis labels font size
                                weight: 'bold'
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: {
                                size: 16, // X-axis labels font size
                                weight: 'bold'
                            },
                            precision: 0
                        }
                    }
                }
            },
            plugins: [ChartDataLabels]
        });

        // New vs Re-Enrollees Pie Chart
        let ctxPie = document.getElementById('enrollmentPieChart').getContext('2d');
        let enrollmentPieChart = new Chart(ctxPie, {
            type: 'pie',
            data: {
                labels: ['New Enrollees', 'Re-Enrollees'],
                datasets: [{
                    label: 'Enrollments',
                    data: [0, 0],
                    backgroundColor: ['rgba(75, 192, 192, 0.7)', 'rgba(255, 206, 86, 0.7)'],
                    borderColor: ['rgba(75, 192, 192, 1)', 'rgba(255, 206, 86, 1)'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 1,
                plugins: {
                    datalabels: {
                        formatter: (value) => value,
                        color: '#fff',
                        font: {
                            weight: 'bold',
                            size: 40
                        }
                    },
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 20 // Legend text size
                            },
                            padding: 20
                        }
                    },
                    tooltip: {
                        bodyFont: {
                            size: 20 // Tooltip text size
                        },
                        titleFont: {
                            size: 25 // Tooltip title size
                        }
                    }
                }
            },
            plugins: [ChartDataLabels]
        });

        // Paid vs Unpaid Pie Chart
        let ctxPaymentPie = document.getElementById('paymentPieChart').getContext('2d');
        let paymentPieChart = new Chart(ctxPaymentPie, {
            type: 'pie',
            data: {
                labels: ['Paid', 'Not Paid'],
                datasets: [{
                    label: 'Payments',
                    data: [0, 0],
                    backgroundColor: ['rgba(54, 162, 235, 0.7)', 'rgba(255, 99, 132, 0.7)'],
                    borderColor: ['rgba(54, 162, 235, 1)', 'rgba(255, 99, 132, 1)'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    datalabels: {
                        formatter: (value) => value,
                        color: '#fff',
                        font: {
                            weight: 'bold',
                            size: 50
                        }
                    },
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 20 // Legend text size
                            },
                            padding: 20
                        }
                    },
                    tooltip: {
                        bodyFont: {
                            size: 20 // Tooltip text size
                        },
                        titleFont: {
                            size: 25 // Tooltip title size
                        }
                    }
                }
            },
            plugins: [ChartDataLabels]
        });

        function loadChart() {
            let isNew = $('#filterIsNew').val();
            let schoolYear = $('#filterSchoolYear').val();
            let gradeLevel = $('#filterGradeLevel').val();

            // --- 1. Bar Chart: Enrollments per Month ---
            $.ajax({
                url: "{{ route('dashboard.getEnrollmentsBarChart') }}",
                data: {
                    is_new: isNew,
                    school_year_id: schoolYear,
                    grade_level: gradeLevel
                },
                success: function(res) {
                    // Update bar chart
                    enrollmentChart.data.labels = res.labels;
                    enrollmentChart.data.datasets[0].data = res.data;
                    enrollmentChart.update();

                    // Update info boxes
                    $('#totalStudents').text(res.total_students);
                    $('#totalParents').text(res.total_parents);
                    $('#totalEnrolled').text(res.total_enrolled);
                }
            });

            // --- 2. Pie Chart: New vs Re-Enrollees vs Not Enrolled ---
            $.ajax({
                url: "{{ route('dashboard.getEnrollmentsPieChart') }}",
                data: {
                    is_new: isNew,
                    school_year_id: schoolYear,
                    grade_level: gradeLevel
                },
                success: function(res) {
                    enrollmentPieChart.data = {
                        labels: res.labels,
                        datasets: [{
                            label: 'Enrollments',
                            data: res.data,
                            backgroundColor: [
                                'rgba(75, 192, 192, 0.7)', // New Enrollees
                                'rgba(255, 206, 86, 0.7)', // Re-Enrollees
                                'rgba(255, 99, 132, 0.7)' // Not Enrolled
                            ],
                            borderColor: [
                                'rgba(75, 192, 192, 1)',
                                'rgba(255, 206, 86, 1)',
                                'rgba(255, 99, 132, 1)'
                            ],
                            borderWidth: 1
                        }]
                    };
                    enrollmentPieChart.update();
                }
            });


            // --- 3. Pie Chart: Paid vs Not Paid ---
            $.ajax({
                url: "{{ route('dashboard.payment_status') }}",
                data: {
                    is_new: isNew,
                    school_year_id: schoolYear,
                    grade_level: gradeLevel
                },
                success: function(res) {
                    paymentPieChart.data.datasets[0].data = res.data;
                    paymentPieChart.update();
                }
            });
        }


        $('#filterIsNew, #filterSchoolYear, #filterGradeLevel').on('change', loadChart);
        $(document).ready(loadChart);
    </script>
@stop
    {{-- <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> 
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script> 
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script> 

    <script>
        // Bar Chart
        let ctxBar = document.getElementById('enrollmentChart').getContext('2d');
        let enrollmentChart = new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [{
                    label: 'Number of Enrollments',
                    data: [],
                    backgroundColor: 'rgba(54, 162, 235, 0.6)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    datalabels: {
                        anchor: 'end',
                        align: 'end',
                        color: '#000',
                        font: {
                            weight: 'bold',
                            size: 20
                        }
                    },
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 20 // Legend text size
                            },
                            padding: 20
                        }
                    },
                    tooltip: {
                        bodyFont: {
                            size: 20 // Tooltip text size
                        },
                        titleFont: {
                            size: 25 // Tooltip title size
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            font: {
                                size: 16, // X-axis labels font size
                                weight: 'bold'
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            font: {
                                size: 16, // X-axis labels font size
                                weight: 'bold'
                            },
                            precision: 0
                        }
                    }
                }
            },
            plugins: [ChartDataLabels]
        });

        // New vs Re-Enrollees Pie Chart
        let ctxPie = document.getElementById('enrollmentPieChart').getContext('2d');
        let enrollmentPieChart = new Chart(ctxPie, {
            type: 'pie',
            data: {
                labels: ['New Enrollees', 'Re-Enrollees'],
                datasets: [{
                    label: 'Enrollments',
                    data: [0, 0],
                    backgroundColor: ['rgba(75, 192, 192, 0.7)', 'rgba(255, 206, 86, 0.7)'],
                    borderColor: ['rgba(75, 192, 192, 1)', 'rgba(255, 206, 86, 1)'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 1,
                plugins: {
                    datalabels: {
                        formatter: (value) => value,
                        color: '#fff',
                        font: {
                            weight: 'bold',
                            size: 40
                        }
                    },
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 20 // Legend text size
                            },
                            padding: 20
                        }
                    },
                    tooltip: {
                        bodyFont: {
                            size: 20 // Tooltip text size
                        },
                        titleFont: {
                            size: 25 // Tooltip title size
                        }
                    }
                }
            },
            plugins: [ChartDataLabels]
        });

        // Paid vs Unpaid Pie Chart
        let ctxPaymentPie = document.getElementById('paymentPieChart').getContext('2d');
        let paymentPieChart = new Chart(ctxPaymentPie, {
            type: 'pie',
            data: {
                labels: ['Paid', 'Not Paid'],
                datasets: [{
                    label: 'Payments',
                    data: [0, 0],
                    backgroundColor: ['rgba(54, 162, 235, 0.7)', 'rgba(255, 99, 132, 0.7)'],
                    borderColor: ['rgba(54, 162, 235, 1)', 'rgba(255, 99, 132, 1)'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    datalabels: {
                        formatter: (value) => value,
                        color: '#fff',
                        font: {
                            weight: 'bold',
                            size: 50
                        }
                    },
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 20 // Legend text size
                            },
                            padding: 20
                        }
                    },
                    tooltip: {
                        bodyFont: {
                            size: 20 // Tooltip text size
                        },
                        titleFont: {
                            size: 25 // Tooltip title size
                        }
                    }
                }
            },
            plugins: [ChartDataLabels]
        });

        function loadChart() {
            let isNew = $('#filterIsNew').val();
            let schoolYear = $('#filterSchoolYear').val();
            let gradeLevel = $('#filterGradeLevel').val();

            // --- 1. Bar Chart: Enrollments per Month ---
            $.ajax({
                url: "{{ route('dashboard.getEnrollmentsBarChart') }}",
                data: {
                    is_new: isNew,
                    school_year_id: schoolYear,
                    grade_level: gradeLevel
                },
                success: function(res) {
                    // Update bar chart
                    enrollmentChart.data.labels = res.labels;
                    enrollmentChart.data.datasets[0].data = res.data;
                    enrollmentChart.update();

                    // Update info boxes
                    $('#totalStudents').text(res.total_students);
                    $('#totalParents').text(res.total_parents);
                    $('#totalEnrolled').text(res.total_enrolled);
                }
            });

            // --- 2. Pie Chart: New vs Re-Enrollees vs Not Enrolled ---
            $.ajax({
                url: "{{ route('dashboard.getEnrollmentsPieChart') }}",
                data: {
                    is_new: isNew,
                    school_year_id: schoolYear,
                    grade_level: gradeLevel
                },
                success: function(res) {
                    enrollmentPieChart.data = {
                        labels: res.labels,
                        datasets: [{
                            label: 'Enrollments',
                            data: res.data,
                            backgroundColor: [
                                'rgba(75, 192, 192, 0.7)', // New Enrollees
                                'rgba(255, 206, 86, 0.7)', // Re-Enrollees
                                'rgba(255, 99, 132, 0.7)' // Not Enrolled
                            ],
                            borderColor: [
                                'rgba(75, 192, 192, 1)',
                                'rgba(255, 206, 86, 1)',
                                'rgba(255, 99, 132, 1)'
                            ],
                            borderWidth: 1
                        }]
                    };
                    enrollmentPieChart.update();
                }
            });


            // --- 3. Pie Chart: Paid vs Not Paid ---
            $.ajax({
                url: "{{ route('dashboard.payment_status') }}",
                data: {
                    is_new: isNew,
                    school_year_id: schoolYear,
                    grade_level: gradeLevel
                },
                success: function(res) {
                    paymentPieChart.data.datasets[0].data = res.data;
                    paymentPieChart.update();
                }
            });
        }


        $('#filterIsNew, #filterSchoolYear, #filterGradeLevel').on('change', loadChart);
        $(document).ready(loadChart);
    </script> --}}
{{-- @stop --}}
