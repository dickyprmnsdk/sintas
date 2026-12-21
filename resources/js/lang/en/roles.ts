const roles = {
    names: {
        admin: 'Administrator',
        mahasiswa: 'Student',
        dosen: 'Lecturer',
        sekprodi: 'Program Secretary',
        kaprodi: 'Head of Program',
    },
    short: {
        admin: 'Administrator',
        mahasiswa: 'Student',
        dosen: 'Lecturer',
        sekprodi: 'Secretary',
        kaprodi: 'Head',
    },
    descriptions: {
        admin: 'Accounts, master data, integrations, and audit.',
        mahasiswa:
            'Submits titles, joins supervision, and registers for defenses.',
        dosen: 'Supervises, approves, and grades according to assignments.',
        sekprodi: 'Program periods, documents, schedules, and graduation.',
        kaprodi: 'Approves titles and assigns supervisors/examiners.',
    },
};

export default roles;
