const settings = {
    title: 'Settings',
    description: 'Manage your profile and account settings',
    nav: {
        profile: 'Profile',
        security: 'Security',
        appearance: 'Appearance',
        language: 'Language',
    },
    profile: {
        headTitle: 'Profile settings',
        title: 'Profile',
        description: 'Update your name and email address',
        name: 'Name',
        namePlaceholder: 'Full name',
        email: 'Email address',
        emailPlaceholder: 'Email address',
    },
    photo: {
        clickHint: 'Click the photo to change it.',
        title: 'Profile photo',
        upload: 'Upload photo',
        change: 'Change photo',
        remove: 'Remove photo',
        hint: 'JPG, PNG, or WEBP, up to 2 MB.',
        sourceUpload: 'A photo you uploaded.',
        sourceSiakad: 'Photo from SIAKAD Cloud. Upload a photo to replace it.',
        sourceNone:
            'No photo yet; your initials are shown. The SIAKAD Cloud photo is used automatically when available.',
    },
    deleteAccount: {
        title: 'Delete account',
        description: 'Delete your account and all of its resources',
        warning: 'Warning',
        warningText: 'Please proceed with caution, this cannot be undone.',
        button: 'Delete account',
        confirmTitle: 'Are you sure you want to delete your account?',
        confirmDescription:
            'Once your account is deleted, all of its resources and data will also be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.',
        password: 'Password',
    },
    security: {
        headTitle: 'Security settings',
        title: 'Update password',
        description:
            'Ensure your account is using a long, random password to stay secure',
        mustChange:
            'You are still using an initial password. Please set a new password before continuing.',
        currentPassword: 'Current password',
        newPassword: 'New password',
        confirmPassword: 'Confirm password',
    },
    appearance: {
        headTitle: 'Appearance settings',
        title: 'Appearance settings',
        description: 'Update the appearance settings for your account',
        light: 'Light',
        dark: 'Dark',
        system: 'System',
    },
    language: {
        headTitle: 'Language settings',
        title: 'Language settings',
        description: 'Choose the language used throughout the application',
        indonesian: 'Indonesia',
        english: 'English',
    },
};

export default settings;
