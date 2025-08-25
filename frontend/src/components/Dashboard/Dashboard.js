import React, { useState, useEffect } from 'react';
import { useAuth } from '../../contexts/AuthContext';
import { dashboardAPI } from '../../services/api';
import AttendanceChart from '../charts/AttendanceChart';
import MarksChart from '../charts/MarksChart';
import RecentNotifications from '../RecentNotifications';
import AIChat from '../AIChat';
import './Dashboard.css';

const Dashboard = () => {
  const [dashboardData, setDashboardData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [activeTab, setActiveTab] = useState('overview');
  const { user } = useAuth();

  useEffect(() => {
    const fetchDashboardData = async () => {
      try {
        const response = await dashboardAPI.getData();
        setDashboardData(response.data);
      } catch (error) {
        console.error('Error fetching dashboard data:', error);
      } finally {
        setLoading(false);
      }
    };

    fetchDashboardData();
  }, []);

  if (loading) {
    return <div className="loading">Loading dashboard...</div>;
  }

  // Mock data for demonstration
  const mockData = {
    attendancePercentage: 85,
    averageMarks: 78.5,
    upcomingClasses: 3,
    pendingTasks: 2,
    attendanceTrend: [
      { date: 'Mon', attendance: 80 },
      { date: 'Tue', attendance: 85 },
      { date: 'Wed', attendance: 90 },
      { date: 'Thu', attendance: 75 },
      { date: 'Fri', attendance: 88 }
    ],
    marksDistribution: [
      { subject: 'Math', marks: 85 },
      { subject: 'Science', marks: 78 },
      { subject: 'English', marks: 92 },
      { subject: 'History', marks: 70 }
    ],
    recentNotifications: [
      { id: 1, title: 'New Assignment', message: 'Math assignment due tomorrow', time: '2 hours ago' },
      { id: 2, title: 'Class Cancelled', message: 'Science class cancelled today', time: '5 hours ago' }
    ]
  };

  const data = dashboardData || mockData;

  return (
    <div className="dashboard-container">
      <div className="dashboard-header">
        <h1>Welcome back, {user?.name}!</h1>
        <p>Here's your personalized dashboard</p>
      </div>

      <div className="dashboard-tabs">
        <button 
          className={activeTab === 'overview' ? 'active' : ''} 
          onClick={() => setActiveTab('overview')}
        >
          Overview
        </button>
        <button 
          className={activeTab === 'attendance' ? 'active' : ''} 
          onClick={() => setActiveTab('attendance')}
        >
          Attendance
        </button>
        <button 
          className={activeTab === 'marks' ? 'active' : ''} 
          onClick={() => setActiveTab('marks')}
        >
          Marks
        </button>
        <button 
          className={activeTab === 'ai' ? 'active' : ''} 
          onClick={() => setActiveTab('ai')}
        >
          AI Assistant
        </button>
      </div>

      <div className="dashboard-content">
        {activeTab === 'overview' && (
          <div className="overview-tab">
            <div className="stats-grid">
              <div className="stat-card">
                <h3>Attendance</h3>
                <p className="stat-value">{data.attendancePercentage}%</p>
                <p className="stat-label">This semester</p>
              </div>
              <div className="stat-card">
                <h3>Average Marks</h3>
                <p className="stat-value">{data.averageMarks}</p>
                <p className="stat-label">Across all subjects</p>
              </div>
              <div className="stat-card">
                <h3>Upcoming Classes</h3>
                <p className="stat-value">{data.upcomingClasses}</p>
                <p className="stat-label">Today</p>
              </div>
              <div className="stat-card">
                <h3>Pending Tasks</h3>
                <p className="stat-value">{data.pendingTasks}</p>
                <p className="stat-label">Assignments & leaves</p>
              </div>
            </div>

            <div className="charts-container">
              <div className="chart-wrapper">
                <h3>Attendance Trend</h3>
                <AttendanceChart data={data.attendanceTrend} />
              </div>
              <div className="chart-wrapper">
                <h3>Marks Distribution</h3>
                <MarksChart data={data.marksDistribution} />
              </div>
            </div>

            <div className="notifications-section">
              <RecentNotifications notifications={data.recentNotifications} />
            </div>
          </div>
        )}

        {activeTab === 'attendance' && (
          <div className="attendance-tab">
            <h2>Attendance Details</h2>
            <p>Attendance details will be displayed here.</p>
          </div>
        )}

        {activeTab === 'marks' && (
          <div className="marks-tab">
            <h2>Marks Details</h2>
            <p>Marks details will be displayed here.</p>
          </div>
        )}

        {activeTab === 'ai' && (
          <div className="ai-tab">
            <AIChat />
          </div>
        )}
      </div>
    </div>
  );
};

export default Dashboard;