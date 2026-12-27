my $old = <<'OLD';
        if (!$userids) {
            return;
        }

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "Y21 did not match";
