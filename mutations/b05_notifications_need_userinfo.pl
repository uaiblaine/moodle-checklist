my $old = <<'OLD';
            $paths[] = new restore_path_element(
                'checklist_comp_notification',
                '/activity/checklist/compnotifications/compnotification'
            );
        }

OLD
chop $old;
my $new = <<'NEW';
        }
        $paths[] = new restore_path_element(
            'checklist_comp_notification',
            '/activity/checklist/compnotifications/compnotification'
        );

NEW
chop $new;
s/\Q$old\E/$new/ or die "B05 did not match";
