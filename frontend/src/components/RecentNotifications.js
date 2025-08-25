import React from 'react';

const RecentNotifications = ({ notifications = [] }) => {
  if (!notifications || notifications.length === 0) {
    return (
      <div>
        <h3>Recent Notifications</h3>
        <p>No notifications available.</p>
      </div>
    );
  }

  return (
    <div>
      <h3>Recent Notifications</h3>
      <div className="notifications-list">
        {notifications.map((notification) => (
          <div key={notification.id} className="notification-item">
            <div className="notification-title">{notification.title}</div>
            <div className="notification-message">{notification.message}</div>
            <div className="notification-time">{notification.time}</div>
          </div>
        ))}
      </div>
    </div>
  );
};

export default RecentNotifications;