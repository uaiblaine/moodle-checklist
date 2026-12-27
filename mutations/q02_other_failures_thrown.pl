my $old = <<'OLD';
            if (!$stored) {
                throw $e;
            }
OLD
chop $old;
my $new = <<'NEW';
            if (!$stored) {
                return false;
            }
NEW
chop $new;
s/\Q$old\E/$new/ or die "Q02 did not match";
