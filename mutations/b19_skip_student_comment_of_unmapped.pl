my $old = <<'OLD';
        if (!$data->usermodified) {
            return;
        }

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "B19 did not match";
