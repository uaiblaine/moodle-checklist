my $old = <<'OLD';
        if (!$data->userid) {
            return;
        }
        // The time
OLD
chop $old;
my $new = <<'NEW';
        // The time
NEW
chop $new;
s/\Q$old\E/$new/ or die "B20 did not match";
